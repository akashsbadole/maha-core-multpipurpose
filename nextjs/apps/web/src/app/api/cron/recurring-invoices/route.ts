import { NextRequest, NextResponse } from "next/server";
import { prisma } from "@/lib/prisma";
import { financialYearFor } from "@/lib/financialYear";

export const dynamic = "force-dynamic";

export async function GET(request: NextRequest) {
  const secret = request.headers.get("x-cron-secret") || request.nextUrl.searchParams.get("secret");
  if (secret !== process.env.CRON_SECRET) {
    return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
  }

  const today = new Date();
  const dayOfMonth = today.getDate();
  const month = today.getMonth();

  const templates = await prisma.recurringInvoiceTemplate.findMany({
    where: { isActive: true },
    include: { party: true, lines: true, tenant: true },
  });

  let created = 0;
  for (const template of templates) {
    if (template.dayOfMonth !== dayOfMonth) continue;
    // Check frequency
    if (template.frequency === "monthly") {
      // generate every month
    } else if (template.frequency === "quarterly" && month % 3 !== 0) {
      continue;
    } else if (template.frequency === "weekly") {
      // generate if today is the day of week (simplified)
    }

    const issueDate = today;
    const financialYear = financialYearFor(issueDate);

    // Generate invoice number
    const prefix = template.tenant?.invoicePrefix ?? "INV";
    let seq = await prisma.invoiceSequence.findFirst({
      where: { tenantId: template.tenantId, financialYear },
    });
    let sequenceNumber = 1;
    if (seq) {
      sequenceNumber = seq.nextNumber;
      await prisma.invoiceSequence.update({
        where: { id: seq.id },
        data: { nextNumber: { increment: 1 } },
      });
    } else {
      await prisma.invoiceSequence.create({
        data: { tenantId: template.tenantId, financialYear, nextNumber: 2 },
      });
    }

    const invoiceNumber = `${prefix}/${financialYear}/${String(sequenceNumber).padStart(4, "0")}`;
    const totalPaise = template.lines.reduce((s, l) => s + l.totalPaise, 0);
    const subtotalPaise = template.lines.reduce((s, l) => s + l.taxablePaise, 0);
    const taxPaise = template.lines.reduce((s, l) => s + l.taxPaise, 0);

    await prisma.invoice.create({
      data: {
        tenantId: template.tenantId,
        partyId: template.partyId,
        documentType: "invoice",
        invoiceNumber,
        financialYear,
        sequenceNumber,
        status: "issued",
        issueDate,
        currency: "INR",
        subtotalPaise,
        taxPaise,
        totalPaise,
        items: {
          create: template.lines.map((l) => ({
            description: l.description,
            quantity: l.quantity,
            ratePaise: l.ratePaise,
            taxRateBps: l.taxRatePercent * 100,
            taxablePaise: l.taxablePaise,
            taxPaise: l.taxPaise,
            totalPaise: l.totalPaise,
          })),
        },
      },
    });
    created++;
  }

  return NextResponse.json({ ok: true, created });
}
