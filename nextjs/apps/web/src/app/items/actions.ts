"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const itemSchema = z.object({
  name: z.string().min(1, "Name is required"),
  hsnSac: z.string().optional(),
  defaultRatePaise: z.coerce.number().default(0),
  defaultTaxRatePercent: z.coerce.number().default(0),
  unit: z.string().default("pcs"),
});

export async function createItem(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = itemSchema.safeParse({
    name: formData.get("name"),
    hsnSac: formData.get("hsnSac"),
    defaultRatePaise: formData.get("defaultRatePaise"),
    defaultTaxRatePercent: formData.get("defaultTaxRatePercent"),
    unit: formData.get("unit"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  await prisma.item.create({
    data: {
      tenantId,
      name: data.name,
      hsnSac: data.hsnSac || null,
      defaultRatePaise: data.defaultRatePaise,
      defaultTaxRatePercent: data.defaultTaxRatePercent,
      unit: data.unit,
    },
  });

  return { ok: true };
}

export async function listItems(tenantId: number) {
  return prisma.item.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 200,
  });
}
