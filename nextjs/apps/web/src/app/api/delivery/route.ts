import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import nodemailer from "nodemailer";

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

  // email channel
  const smtpHost = process.env.SMTP_HOST;
  const smtpPort = Number(process.env.SMTP_PORT || 587);
  const smtpUser = process.env.SMTP_USER;
  const smtpPass = process.env.SMTP_PASS;
  const smtpFrom = process.env.SMTP_FROM || smtpUser;

  if (!smtpHost || !smtpUser || !smtpPass) {
    console.log(`[EMAIL] to=${to} subject=${subject} body=${messageBody}`);
    return NextResponse.json({ ok: true, channel: "email", queued: true, note: "SMTP not configured; logged" });
  }

  try {
    const transporter = nodemailer.createTransport({
      host: smtpHost,
      port: smtpPort,
      secure: smtpPort === 465,
      auth: { user: smtpUser, pass: smtpPass },
    });

    await transporter.sendMail({
      from: smtpFrom,
      to,
      subject: subject || "Notification",
      text: messageBody || "",
    });

    return NextResponse.json({ ok: true, channel: "email", sent: true });
  } catch (err) {
    console.error("Email send failed:", err);
    return NextResponse.json({ ok: false, channel: "email", error: (err as Error).message }, { status: 500 });
  }
}
