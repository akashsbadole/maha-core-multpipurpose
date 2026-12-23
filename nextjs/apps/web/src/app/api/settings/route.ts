import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const settings = await prisma.tenant.findUnique({
    where: { id: tenantId },
    select: {
      name: true,
      businessType: true,
      phone: true,
      gstin: true,
      address: true,
      bankDetails: true,
      upiId: true,
      invoicePrefix: true,
      plan: true,
      trialEndsAt: true,
      isActive: true,
    },
  });

  if (!settings) {
    return NextResponse.json({ error: "Tenant not found" }, { status: 404 });
  }

  return NextResponse.json(settings);
}

export async function POST(_request: Request) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const body = await _request.json();
  await prisma.tenant.update({
    where: { id: tenantId },
    data: body,
  });

  return NextResponse.json({ ok: true });
}