import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const items = await prisma.item.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 200,
    select: {
      id: true,
      name: true,
      hsnSac: true,
      defaultRatePaise: true,
      defaultTaxRatePercent: true,
      unit: true,
      createdAt: true,
    },
  });

  return NextResponse.json(items);
}