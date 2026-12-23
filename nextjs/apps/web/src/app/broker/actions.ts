import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createBrokerLead(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.brokerLead.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || ""), phone: String(formData.get("phone") || "") || null },
  });
  redirect("/broker");
}

export async function createBrokerProperty(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.brokerProperty.create({
    data: { tenantId: session.tenant.id, title: String(formData.get("title") || ""), pricePaise: Math.round(Number(formData.get("price") || 0) * 100) },
  });
  redirect("/broker");
}
