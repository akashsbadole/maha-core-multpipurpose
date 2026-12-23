import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createPhotoClient(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.photoClient.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || ""), phone: String(formData.get("phone") || "") || null },
  });
  redirect("/photographer");
}

export async function createShoot(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.shoot.create({
    data: { tenantId: session.tenant.id, clientId: Number(formData.get("clientId")), eventDate: new Date(String(formData.get("eventDate") || new Date().toISOString())) },
  });
  redirect("/photographer");
}
