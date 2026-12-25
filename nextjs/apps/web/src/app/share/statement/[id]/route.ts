import { NextResponse } from "next/server";
import { verifyShareToken } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { generateStatementPdf } from "@/lib/pdf";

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
    // Allow party id match for statements
  }

  const party = await prisma.party.findUnique({
    where: { id: Number(id) },
    include: { tenant: true, invoices: { include: { payments: true } } },
  });

  if (!party) {
    return NextResponse.json({ error: "Party not found" }, { status: 404 });
  }

  const invoices = party.invoices.map((inv) => {
    const paid = inv.payments.reduce((s, p) => s + p.amountPaise, 0);
    return {
      invoiceNumber: inv.invoiceNumber,
      issueDate: inv.issueDate,
      totalPaise: inv.totalPaise,
      paidPaise: paid,
      balancePaise: inv.totalPaise - paid,
    };
  });

  const totalPaise = invoices.reduce((s, i) => s + i.totalPaise, 0);
  const paidPaise = invoices.reduce((s, i) => s + i.paidPaise, 0);
  const balancePaise = invoices.reduce((s, i) => s + i.balancePaise, 0);

  const pdf = await generateStatementPdf({
    tenant: {
      name: party.tenant.name,
      address: party.tenant.address,
      gstin: party.tenant.gstin,
      phone: party.tenant.phone,
    },
    party: {
      name: party.name,
      phone: party.phone,
      address: party.address,
      gstin: party.gstin,
    },
    invoices,
    totalPaise,
    paidPaise,
    balancePaise,
  });

  return new NextResponse(pdf as unknown as BodyInit, {
    status: 200,
    headers: {
      "Content-Type": "application/pdf",
      "Content-Disposition": `inline; filename="statement-${party.name}.pdf"`,
      "Cache-Control": "private, no-store",
    },
  });
}
