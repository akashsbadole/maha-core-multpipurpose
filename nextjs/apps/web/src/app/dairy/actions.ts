import { Prisma } from "@prisma/client";
import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createCattle(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.cattle.create({
    data: { tenantId: session.tenant.id, tag: String(formData.get("tag") || ""), breed: String(formData.get("breed") || "") || null },
  });
  redirect("/dairy");
}

export async function createRateChart(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");

  await prisma.rateChart.create({
    data: {
      tenantId: session.tenant.id,
      effectiveFrom: new Date(String(formData.get("effectiveFrom"))),
      effectiveTo: formData.get("effectiveTo") ? new Date(String(formData.get("effectiveTo"))) : null,
      ratePerLiterPaise: Math.round(Number(formData.get("ratePerLiterPaise") || 0) * 100),
      fatPercent: formData.get("fatPercent") ? new Prisma.Decimal(String(formData.get("fatPercent"))) : null,
      snfPercent: formData.get("snfPercent") ? new Prisma.Decimal(String(formData.get("snfPercent"))) : null,
    },
  });
  redirect("/dairy");
}

export async function getActiveRate(date?: string) {
  const session = await requireSession();
  if (!session.tenant?.id) return null;

  const targetDate = date ? new Date(date) : new Date();
  const rate = await prisma.rateChart.findFirst({
    where: {
      tenantId: session.tenant.id,
      effectiveFrom: { lte: targetDate },
      ...(date ? { OR: [{ effectiveTo: null }, { effectiveTo: { gte: targetDate } }] } : {}),
    },
    orderBy: { effectiveFrom: "desc" },
  });
  return rate?.ratePerLiterPaise ?? null;
}

export async function createMilkRecordWithRate(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");

  const recordedAt = new Date();
  const rate = await prisma.rateChart.findFirst({
    where: {
      tenantId: session.tenant.id,
      effectiveFrom: { lte: recordedAt },
      OR: [{ effectiveTo: null }, { effectiveTo: { gte: recordedAt } }],
    },
    orderBy: { effectiveFrom: "desc" },
  });

  await prisma.milkRecord.create({
    data: {
      tenantId: session.tenant.id,
      cattleId: Number(formData.get("cattleId")),
      quantityMl: Number(formData.get("quantityMl") || 0),
      ratePaise: rate?.ratePerLiterPaise ?? 0,
      recordedAt,
    },
  });
  redirect("/dairy");
}
