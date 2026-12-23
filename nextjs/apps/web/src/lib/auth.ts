import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { getServerSession } from "next-auth";
import { createHmac, createHash } from "crypto";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";

export interface AuthSession {
  user: {
    id: number;
    name: string;
    email: string | null;
    phone: string;
    role: string;
    isActive: boolean;
    tenantId: number | null;
  };
  tenant: {
    id: number;
    name: string;
    slug: string;
    businessType: string;
    plan: string;
    isActive: boolean;
    trialEndsAt: Date | null;
    invoicePrefix: string;
  } | null;
}

export async function getSession(): Promise<AuthSession | null> {
  const session = await getServerSession(authOptions);
  if (!session) return null;
  const user = session.user;
  if (!user?.isActive) return null;
  return {
    user: {
      id: user.id,
      name: user.name,
      email: user.email,
      phone: user.phone,
      role: user.role,
      isActive: user.isActive,
      tenantId: user.tenantId ?? null,
    },
    tenant: user.tenant || null,
  };
}

export async function requireSession(): Promise<AuthSession> {
  const session = await getSession();
  if (!session) redirect("/login");
  return session;
}

export async function signOut() {
  const cookieStore = await cookies();
  cookieStore.delete("next-auth.session-token");
  cookieStore.delete("next-auth.csrf-token");
  cookieStore.delete("next-auth.callback-url");
}

export function signShareToken(invoiceId: number, expiresAt: number): string {
  const secret = process.env.SHARE_SECRET || "dev-share-secret";
  const payload = `${invoiceId}|${expiresAt}`;
  const sig = createHmac("sha256", secret).update(payload).digest("base64url");
  return Buffer.from(`${payload}|${sig}`).toString("base64url");
}

export function verifyShareToken(token: string): { invoiceId: number } | null {
  try {
    const decoded = Buffer.from(token, "base64url").toString("utf8");
    const [invoiceId, expiresAt, sig] = decoded.split("|");
    if (!invoiceId || !expiresAt || !sig) return null;
    if (Number(expiresAt) < Date.now()) return null;
    const secret = process.env.SHARE_SECRET || "dev-share-secret";
    const expected = createHmac("sha256", secret).update(`${invoiceId}|${expiresAt}`).digest("base64url");
    if (!timingSafeEqual(sig, expected)) return null;
    return { invoiceId: Number(invoiceId) };
  } catch {
    return null;
  }
}

function timingSafeEqual(a: string, b: string): boolean {
  if (a.length !== b.length) return false;
  let result = 0;
  for (let i = 0; i < a.length; i++) {
    result |= a.charCodeAt(i) ^ b.charCodeAt(i);
  }
  return result === 0;
}

export function sha256(input: string): string {
  return createHash("sha256").update(input).digest("hex");
}
