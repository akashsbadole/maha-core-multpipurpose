import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createVehicle(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.vehicle.create({
    data: { tenantId: session.tenant.id, number: String(formData.get("number") || ""), type: String(formData.get("type") || "") || null },
  });
  redirect("/transport");
}

export async function createDriver(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.driver.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || ""), phone: String(formData.get("phone") || "") || null },
  });
  redirect("/transport");
}
