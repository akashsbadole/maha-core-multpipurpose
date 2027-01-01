import { NextResponse } from "next/server";
import { generateInvoicePdf } from "@/lib/pdf";

export async function POST(request: Request) {
  const body = await request.json();
  const { businessName, partyName, partyPhone, issueDate, notes, lines } = body;

  const items = (lines || []).map((l: { description: string; quantity: number; ratePaise: number; taxRatePercent: number }) => {
    const taxablePaise = Math.round(l.quantity * l.ratePaise);
    const taxPaise = Math.round((taxablePaise * l.taxRatePercent) / 100);
    return {
      description: l.description,
      quantity: l.quantity,
      ratePaise: l.ratePaise,
      taxRateBps: Math.round(l.taxRatePercent * 100),
      taxablePaise,
      taxPaise,
      totalPaise: taxablePaise + taxPaise,
    };
  });

  const subtotalPaise = items.reduce((s: number, i: { taxablePaise: number }) => s + i.taxablePaise, 0);
  const taxPaise = items.reduce((s: number, i: { taxPaise: number }) => s + i.taxPaise, 0);
  const totalPaise = subtotalPaise + taxPaise;

  const pdf = await generateInvoicePdf({
    id: 0,
    invoiceNumber: `FREE-${Date.now()}`,
    financialYear: "2026-27",
    documentType: "invoice",
    status: "draft",
    issueDate: new Date(issueDate || Date.now()),
    dueDate: null,
    party: partyName ? { name: partyName, phone: partyPhone || null, address: null, gstin: null } : null,
    tenant: {
      name: businessName || "My Business",
      address: null,
      gstin: null,
      phone: null,
      invoicePrefix: "INV",
    },
    items,
    subtotalPaise,
    taxPaise,
    totalPaise,
    currency: "INR",
    notes: notes || null,
  });

  return new NextResponse(pdf as unknown as BodyInit, {
    status: 200,
    headers: {
      "Content-Type": "application/pdf",
      "Content-Disposition": 'attachment; filename="free-invoice.pdf"',
      "Cache-Control": "no-store",
    },
  });
}
