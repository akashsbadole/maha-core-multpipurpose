"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const medicineSchema = z.object({
  name: z.string().min(1, "Name is required"),
  hsnSac: z.string().optional(),
  unit: z.string().default("pcs"),
  minStock: z.coerce.number().int().default(0),
});

export async function createMedicine(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = medicineSchema.safeParse({
    name: formData.get("name"),
    hsnSac: formData.get("hsnSac"),
    unit: formData.get("unit"),
    minStock: formData.get("minStock"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const medicine = await prisma.medicine.create({
    data: {
      tenantId,
      name: data.name,
      hsnSac: data.hsnSac || null,
      unit: data.unit,
      minStock: data.minStock,
    },
  });

  return { ok: true, medicineId: medicine.id };
}

export async function addBatch(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const medicineId = Number(formData.get("medicineId"));
  const batchNumber = String(formData.get("batchNumber") || "").trim();
  const expiryDate = String(formData.get("expiryDate") || "");
  const quantity = Number(formData.get("quantity") || 0);
  const ratePaise = Math.round(Number(formData.get("rate") || 0) * 100);

  if (!medicineId || !batchNumber || !expiryDate) {
    return { error: "Medicine, batch number and expiry date are required" };
  }

  const medicine = await prisma.medicine.findFirst({ where: { id: medicineId, tenantId } });
  if (!medicine) return { error: "Medicine not found" };

  await prisma.medicineBatch.create({
    data: {
      tenantId,
      medicineId,
      batchNumber,
      expiryDate: new Date(expiryDate),
      quantity,
      ratePaise,
    },
  });

  return { ok: true };
}

export async function dispenseMedicine(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const medicineId = Number(formData.get("medicineId"));
  const quantity = Number(formData.get("quantity") || 0);
  if (!medicineId || quantity <= 0) return { error: "Medicine and quantity required" };

  // FEFO: order batches by expiry date ascending, only non-expired with stock
  const batches = await prisma.medicineBatch.findMany({
    where: { medicineId, tenantId, quantity: { gt: 0 }, expiryDate: { gte: new Date() } },
    orderBy: { expiryDate: "asc" },
  });

  let remaining = quantity;
  for (const batch of batches) {
    if (remaining <= 0) break;
    const deduct = Math.min(batch.quantity, remaining);
    await prisma.medicineBatch.update({
      where: { id: batch.id },
      data: { quantity: batch.quantity - deduct },
    });
    remaining -= deduct;
  }

  if (remaining > 0) {
    return { error: `Insufficient stock. Short by ${remaining} units.` };
  }

  return { ok: true };
}

export async function listMedicines(tenantId: number) {
  return prisma.medicine.findMany({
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
}
