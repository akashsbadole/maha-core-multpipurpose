import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const payments = await prisma.payment.findMany({
    where: { tenantId },
    orderBy: { paidAt: "desc" },
    take: 200,
    include: { party: true, invoice: true },
  });

  return NextResponse.json(payments);
}
