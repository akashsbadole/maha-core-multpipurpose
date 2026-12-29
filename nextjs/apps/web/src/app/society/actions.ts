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

export async function generateMonthlyCharges(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;

  const month = String(formData.get("month") || "");
  const defaultAmount = Math.round(Number(formData.get("defaultAmount") || 0) * 100);

  if (!month || !defaultAmount) {
    return { error: "Month and default amount are required" };
  }

  const members = await prisma.societyMember.findMany({ where: { tenantId } });

  for (const member of members) {
    const existing = await prisma.societyMaintenance.findFirst({
      where: { tenantId, memberId: member.id, month },
    });
    if (!existing) {
      await prisma.societyMaintenance.create({
        data: { tenantId, memberId: member.id, amountPaise: defaultAmount, month },
      });
    }
  }

  redirect("/society");
}
