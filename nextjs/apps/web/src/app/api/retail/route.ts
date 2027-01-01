import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const [products, sales] = await Promise.all([
    prisma.product.findMany({
      where: { tenantId },
      orderBy: { name: "asc" },
      take: 200,
    }),
    prisma.retailSale.findMany({
      where: { tenantId },
      orderBy: { createdAt: "desc" },
      take: 200,
      include: { party: true },
    }),
  ]);

  return NextResponse.json({ products, sales });
}
