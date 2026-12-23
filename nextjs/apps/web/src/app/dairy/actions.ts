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

export async function createMilkRecord(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.milkRecord.create({
    data: { tenantId: session.tenant.id, cattleId: Number(formData.get("cattleId")), quantityMl: Number(formData.get("quantityMl") || 0), recordedAt: new Date() },
  });
  redirect("/dairy");
}
