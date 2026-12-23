import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const parties = await prisma.party.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 200,
    select: {
      id: true,
      name: true,
      phone: true,
      email: true,
      address: true,
      gstin: true,
      openingBalancePaise: true,
      createdAt: true,
    },
  });

  return NextResponse.json(parties);
}