import { NextRequest, NextResponse } from "next/server";
import { prisma } from "@/lib/prisma";

export const dynamic = "force-dynamic";

export async function GET(request: NextRequest) {
  const secret = request.headers.get("x-cron-secret") || request.nextUrl.searchParams.get("secret");
  if (secret !== process.env.CRON_SECRET) {
    return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
  }

  const today = new Date();
  const dueInvoices = await prisma.invoice.findMany({
    where: {
      status: { in: ["issued", "partial"] },
      dueDate: { lte: today },
    },
    include: { party: true, tenant: true },
  });

  let created = 0;
  for (const inv of dueInvoices) {
    const existing = await prisma.reminder.findFirst({
      where: { invoiceId: inv.id, status: "pending" },
    });
    if (existing) continue;

    await prisma.reminder.create({
      data: {
        tenantId: inv.tenantId,
        partyId: inv.partyId ?? 0,
        invoiceId: inv.id,
        channel: "email",
        subject: `Payment reminder for ${inv.invoiceNumber}`,
        body: `Invoice ${inv.invoiceNumber} for ${inv.party?.name ?? "customer"} is due.`,
        scheduledAt: today,
        status: "pending",
      },
    });
    created++;
  }

  return NextResponse.json({ ok: true, created });
}
