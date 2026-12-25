import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number; tenantId?: number } | undefined);
  const tenantId = user?.tenantId;
  if (!tenantId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const entries = await prisma.catalogueEntry.findMany({
    where: { tenantId },
    orderBy: { createdAt: "desc" },
    select: { id: true, name: true, category: true, pricePaise: true, isActive: true, isPublished: true },
  });

  return NextResponse.json({ entries });
}

export async function POST(request: NextRequest) {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number; tenantId?: number } | undefined);
  const tenantId = user?.tenantId;
  if (!tenantId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const body = await request.json();
  const { name, pricePaise, category } = body;
  if (!name) {
    return NextResponse.json({ error: "Name is required" }, { status: 400 });
  }

  const entry = await prisma.catalogueEntry.create({
    data: {
      tenantId,
      name,
      pricePaise: Number(pricePaise) || 0,
      category: category || null,
    },
    select: { id: true, name: true, category: true, pricePaise: true, isActive: true, isPublished: true },
  });

  return NextResponse.json({ entry });
}
