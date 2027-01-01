import { NextRequest, NextResponse } from "next/server";
import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const settingsSchema = z.object({
  name: z.string().min(1),
  businessType: z.string().min(1),
  phone: z.string().optional().nullable(),
  gstin: z.string().optional().nullable(),
  address: z.string().optional().nullable(),
  bankDetails: z.string().optional().nullable(),
  upiId: z.string().optional().nullable(),
  invoicePrefix: z.string().min(1),
});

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

export async function POST(request: NextRequest) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const body = await request.json();
  const parsed = settingsSchema.safeParse(body);
  if (!parsed.success) {
    return NextResponse.json(
      { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors },
      { status: 400 },
    );
  }

  const data = parsed.data;
  await prisma.tenant.update({
    where: { id: tenantId },
    data: {
      name: data.name,
      businessType: data.businessType,
      phone: data.phone || null,
      gstin: data.gstin || null,
      address: data.address || null,
      bankDetails: data.bankDetails || null,
      upiId: data.upiId || null,
      invoicePrefix: data.invoicePrefix,
    },
  });

  return NextResponse.json({ ok: true });
}
