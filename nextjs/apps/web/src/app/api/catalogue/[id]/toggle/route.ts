import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import { prisma } from "@/lib/prisma";

export async function POST(request: NextRequest, { params }: { params: Promise<{ id: string }> }) {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number; tenantId?: number } | undefined);
  const tenantId = user?.tenantId;
  if (!tenantId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const { id } = await params;
  const entryId = Number(id);

  const entry = await prisma.catalogueEntry.findFirst({ where: { id: entryId, tenantId } });
  if (!entry) {
    return NextResponse.json({ error: "Not found" }, { status: 404 });
  }

  await prisma.catalogueEntry.update({
    where: { id: entry.id },
    data: { isActive: !entry.isActive },
  });

  return NextResponse.json({ ok: true });
}
