import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createGymMember(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;
  await prisma.gymMember.create({
    data: {
      tenantId,
      name: String(formData.get("name") || ""),
      phone: String(formData.get("phone") || "") || null,
      email: String(formData.get("email") || "") || null,
    },
  });
  redirect("/gym");
}

export async function createGymPlan(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;
  await prisma.gymPlan.create({
    data: {
      tenantId,
      name: String(formData.get("name") || ""),
      pricePaise: Math.round(Number(formData.get("price") || 0) * 100),
      durationMonths: Number(formData.get("duration") || 1),
    },
  });
  redirect("/gym");
}
