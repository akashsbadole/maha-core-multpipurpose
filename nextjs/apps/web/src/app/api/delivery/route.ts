import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";

export async function POST(request: NextRequest) {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number; tenantId?: number } | undefined);
  const tenantId = user?.tenantId;
  if (!tenantId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const body = await request.json();
  const { channel, to, subject, body: messageBody, invoiceId } = body;

  if (channel === "whatsapp") {
    const phone = String(to || "").replace(/\D/g, "");
    const text = encodeURIComponent(messageBody || "");
    const url = `https://wa.me/${phone}?text=${text}`;
    return NextResponse.json({ ok: true, channel: "whatsapp", clickToChatUrl: url });
  }

  // email channel - log for now (SMTP integration requires nodemailer)
  console.log(`[EMAIL] to=${to} subject=${subject} body=${messageBody}`);
  return NextResponse.json({ ok: true, channel: "email", queued: true, note: "Email queued (SMTP not configured)" });
}
