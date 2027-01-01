import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const creditNotes = await prisma.invoice.findMany({
    where: { tenantId, documentType: "credit-note" },
    orderBy: { createdAt: "desc" },
    take: 200,
    select: {
      id: true,
      invoiceNumber: true,
      party: { select: { name: true } },
      issueDate: true,
      totalPaise: true,
    },
  });

  return NextResponse.json(creditNotes);
}
