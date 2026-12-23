import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import { prisma } from "@/lib/prisma";
import { generateSecret, verify, generateURI } from "otplib";

export async function GET() {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number } | undefined);
  const userId = user?.id;
  if (!userId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const dbUser = await prisma.user.findUnique({ where: { id: userId } });
  if (!dbUser) return NextResponse.json({ error: "User not found" }, { status: 404 });

  const secret = generateSecret();
  const otpauth = generateURI({
    secret,
    label: dbUser.phone || dbUser.email || `user-${userId}`,
    issuer: "MahaCore",
  });

  await prisma.user.update({
    where: { id: userId },
    data: { twoFactorSecret: secret },
  });

  return NextResponse.json({ secret, otpauth });
}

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
  if (!dbUser || !dbUser.twoFactorSecret) {
    return NextResponse.json({ error: "No 2FA setup found" }, { status: 400 });
  }

  const valid = verify({ token, secret: dbUser.twoFactorSecret });
  if (!valid) return NextResponse.json({ error: "Invalid verification code" }, { status: 400 });

  await prisma.user.update({
    where: { id: userId },
    data: { twoFactorEnabled: true },
  });

  return NextResponse.json({ ok: true });
}
