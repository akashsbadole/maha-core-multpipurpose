"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const settingsSchema = z.object({
  name: z.string().min(1),
  businessType: z.string().min(1),
  phone: z.string().optional(),
  gstin: z.string().optional(),
  address: z.string().optional(),
  bankDetails: z.string().optional(),
  upiId: z.string().optional(),
  invoicePrefix: z.string().min(1),
});

export async function updateTenantSettings(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = settingsSchema.safeParse({
    name: formData.get("name"),
    businessType: formData.get("businessType"),
    phone: formData.get("phone"),
    gstin: formData.get("gstin"),
    address: formData.get("address"),
    bankDetails: formData.get("bankDetails"),
    upiId: formData.get("upiId"),
    invoicePrefix: formData.get("invoicePrefix"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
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

  return { ok: true };
}

export async function getTenantSettings(tenantId: number) {
  return prisma.tenant.findUnique({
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
}
