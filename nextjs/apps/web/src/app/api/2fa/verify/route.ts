import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import { prisma } from "@/lib/prisma";
import { verify } from "otplib";
import { cookies } from "next/headers";

const TWO_FA_COOKIE = "maha_2fa_verified";
const TWO_FA_TTL_MS = 60 * 60 * 1000;

export async function POST(request: NextRequest) {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number } | undefined);
  const userId = user?.id;
  if (!userId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const body = await request.json();
  const token: string = body.token || "";
  const dbUser = await prisma.user.findUnique({ where: { id: userId } });
  if (!dbUser || !dbUser.twoFactorSecret || !dbUser.twoFactorEnabled) {
    return NextResponse.json({ error: "2FA not configured" }, { status: 400 });
  }

  const valid = verify({ token, secret: dbUser.twoFactorSecret });
  if (!valid) return NextResponse.json({ error: "Invalid verification code" }, { status: 400 });

  const cookieStore = await cookies();
  cookieStore.set(TWO_FA_COOKIE, "1", {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: TWO_FA_TTL_MS / 1000,
  });

  return NextResponse.json({ ok: true });
}
