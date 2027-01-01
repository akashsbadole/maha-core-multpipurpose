import { NextResponse } from "next/server";
import { verifyShareToken } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { generateInvoicePdf } from "@/lib/pdf";

export async function GET(
  _request: Request,
  { params }: { params: Promise<{ id: string }> },
) {
  const { id } = await params;
  const { searchParams } = new URL(_request.url);
  const token = searchParams.get("token");

  if (!token) {
    return NextResponse.json({ error: "Missing share token" }, { status: 400 });
  }

  const payload = verifyShareToken(token);
  if (!payload || payload.invoiceId !== Number(id)) {
    return NextResponse.json({ error: "Invalid or expired share link" }, { status: 401 });
  }

  const invoice = await prisma.invoice.findUnique({
    where: { id: Number(id) },
    include: { party: true, tenant: true, items: true },
  });

  if (!invoice) {
    return NextResponse.json({ error: "Invoice not found" }, { status: 404 });
  }

  const pdf = await generateInvoicePdf({
    id: invoice.id,
    invoiceNumber: invoice.invoiceNumber,
    financialYear: invoice.financialYear,
    documentType: invoice.documentType,
    status: invoice.status,
    issueDate: invoice.issueDate,
    dueDate: invoice.dueDate,
    party: invoice.party
      ? {
          name: invoice.party.name,
          phone: invoice.party.phone,
          address: invoice.party.address,
          gstin: invoice.party.gstin,
        }
      : null,
    tenant: {
      name: invoice.tenant.name,
      address: invoice.tenant.address,
      gstin: invoice.tenant.gstin,
      phone: invoice.tenant.phone,
      invoicePrefix: invoice.tenant.invoicePrefix,
    },
    items: invoice.items.map((item) => ({
      description: item.description,
      quantity: item.quantity,
      ratePaise: item.ratePaise,
      taxRateBps: item.taxRateBps,
      taxablePaise: item.taxablePaise,
      taxPaise: item.taxPaise,
      totalPaise: item.totalPaise,
    })),
    subtotalPaise: invoice.subtotalPaise,
    taxPaise: invoice.taxPaise,
    totalPaise: invoice.totalPaise,
    currency: invoice.currency,
    notes: invoice.notes,
  });

  return new NextResponse(pdf as unknown as BodyInit, {
    status: 200,
    headers: {
      "Content-Type": "application/pdf",
      "Content-Disposition": `inline; filename="${invoice.invoiceNumber}.pdf"`,
      "Cache-Control": "private, no-store",
    },
  });
}
