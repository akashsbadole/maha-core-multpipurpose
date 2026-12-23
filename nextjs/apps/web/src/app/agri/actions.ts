import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createFarm(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.farm.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || ""), location: String(formData.get("location") || "") || null },
  });
  redirect("/agri");
}

export async function createCrop(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.crop.create({
    data: { tenantId: session.tenant.id, farmId: Number(formData.get("farmId")), name: String(formData.get("name") || ""), area: String(formData.get("area") || "") || null },
  });
  redirect("/agri");
}
