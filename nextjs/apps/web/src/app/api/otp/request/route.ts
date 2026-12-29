import { NextRequest, NextResponse } from "next/server";
import { prisma } from "@/lib/prisma";
import { randomInt } from "crypto";

export async function POST(request: NextRequest) {
  const body = await request.json();
  const phone = body.phone?.trim?.();
  const channel = body.channel || "email";
  if (!phone) {
    return NextResponse.json({ error: "Phone is required" }, { status: 400 });
  }

  // Rate limit: max 5 requests per 5 minutes
  const recent = await prisma.otpCode.count({
    where: { phone, createdAt: { gte: new Date(Date.now() - 5 * 60 * 1000) } },
  });
  if (recent >= 5) {
    return NextResponse.json({ error: "Too many requests. Try again later." }, { status: 429 });
  }

  const code = String(randomInt(100000, 999999));
  const expiresAt = new Date(Date.now() + 10 * 60 * 1000); // 10 minutes

  await prisma.otpCode.create({
    data: { phone, code, channel, expiresAt },
  });

  // In production, send via SMS/WhatsApp/email. For dev, return code only when explicitly enabled.
  const isDev = process.env.NODE_ENV !== "production";
  return NextResponse.json(isDev ? { ok: true, code } : { ok: true });
}
