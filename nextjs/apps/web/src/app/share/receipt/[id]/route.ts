import { NextResponse } from "next/server";
import { prisma } from "@/lib/prisma";
import { generateReceiptPdf } from "@/lib/pdf";

export async function GET(
  _request: Request,
  { params }: { params: Promise<{ id: string }> },
) {
  const { id } = await params;

  const payment = await prisma.payment.findUnique({
    where: { id: Number(id) },
    include: { party: true, tenant: true, invoice: true },
  });

  if (!payment) {
    return NextResponse.json({ error: "Payment not found" }, { status: 404 });
  }

  const pdf = await generateReceiptPdf({
    tenant: {
      name: payment.tenant.name,
      address: payment.tenant.address,
      gstin: payment.tenant.gstin,
      phone: payment.tenant.phone,
    },
    party: payment.party ? { name: payment.party.name, phone: payment.party.phone } : null,
    payment: {
      id: payment.id,
      amountPaise: payment.amountPaise,
      method: payment.method,
      paidAt: payment.paidAt,
      notes: payment.notes,
    },
    invoiceNumber: payment.invoice?.invoiceNumber ?? null,
  });

  return new NextResponse(pdf as unknown as BodyInit, {
    status: 200,
    headers: {
      "Content-Type": "application/pdf",
      "Content-Disposition": `inline; filename="receipt-${payment.id}.pdf"`,
      "Cache-Control": "private, no-store",
    },
  });
}
