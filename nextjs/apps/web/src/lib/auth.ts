import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { createHmac, randomBytes, createHash } from "crypto";
import bcrypt from "bcryptjs";
import { prisma } from "@/lib/prisma";

export const SESSION_COOKIE = "maha_session";
export const SESSION_TTL_MS = 7 * 24 * 60 * 60 * 1000;

export function sha256(input: string): string {
  return createHash("sha256").update(input).digest("hex");
}

export async function hashPassword(password: string): Promise<string> {
  return bcrypt.hash(password, 12);
}

export async function verifyPassword(password: string, hash: string): Promise<boolean> {
  return bcrypt.compare(password, hash);
}

export async function createSession(userId: number, tenantId: number | null): Promise<void> {
  const token = randomBytes(32).toString("base64url");
  const tokenHash = sha256(token);
  const expiresAt = new Date(Date.now() + SESSION_TTL_MS);

  await prisma.session.create({
    data: {
      userId,
      tenantId: tenantId ?? 0,
      tokenHash,
      expiresAt,
    },
  });

  const cookieStore = await cookies();
  cookieStore.set(SESSION_COOKIE, token, {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: SESSION_TTL_MS / 1000,
  });
}

export async function destroySession(): Promise<void> {
  const cookieStore = await cookies();
  cookieStore.set(SESSION_COOKIE, "", {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: 0,
  });
}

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
  const cookieStore = await cookies();
  const token = cookieStore.get(SESSION_COOKIE)?.value;
  if (!token) return null;

  const session = await prisma.session.findUnique({
    where: { tokenHash: sha256(token) },
    include: {
      user: {
        include: { tenant: true },
      },
    },
  });

  if (!session) return null;
  if (session.expiresAt < new Date()) return null;
  if (!session.user?.isActive) return null;
  if (session.user.tenantId !== null && (!session.user.tenant || !session.user.tenant.isActive)) return null;

  return {
    user: {
      id: session.user.id,
      name: session.user.name,
      email: session.user.email,
      phone: session.user.phone,
      role: session.user.role,
      isActive: session.user.isActive,
      tenantId: session.user.tenantId ?? null,
    },
    tenant: session.user.tenant
      ? {
          id: session.user.tenant.id,
          name: session.user.tenant.name,
          slug: session.user.tenant.slug,
          businessType: session.user.tenant.businessType,
          plan: session.user.tenant.plan,
          isActive: session.user.tenant.isActive,
          trialEndsAt: session.user.tenant.trialEndsAt,
          invoicePrefix: session.user.tenant.invoicePrefix,
        }
      : null,
  };
}

export async function requireSession(): Promise<AuthSession> {
  const session = await getSession();
  if (!session) redirect("/login");
  return session;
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