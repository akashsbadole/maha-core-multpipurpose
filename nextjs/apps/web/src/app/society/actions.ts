import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createSocietyMember(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.societyMember.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || ""), flatNo: String(formData.get("flatNo") || "") || null, phone: String(formData.get("phone") || "") || null },
  });
  redirect("/society");
}

export async function createSocietyMaintenance(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.societyMaintenance.create({
    data: { tenantId: session.tenant.id, memberId: Number(formData.get("memberId")), amountPaise: Math.round(Number(formData.get("amount") || 0) * 100), month: String(formData.get("month") || "") },
  });
  redirect("/society");
}
