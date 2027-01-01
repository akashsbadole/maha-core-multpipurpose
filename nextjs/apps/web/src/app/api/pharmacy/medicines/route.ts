import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const medicines = await prisma.medicine.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 200,
    include: {
      batches: {
        orderBy: { expiryDate: "asc" },
        select: {
          id: true,
          batchNumber: true,
          expiryDate: true,
          quantity: true,
          ratePaise: true,
        },
      },
    },
  });

  return NextResponse.json(medicines);
}
