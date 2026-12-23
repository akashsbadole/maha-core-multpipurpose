import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createRecurringTemplate(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant?.id;
  const partyId = Number(formData.get("partyId"));
  const frequency = String(formData.get("frequency") || "monthly");
  const dayOfMonth = Number(formData.get("dayOfMonth") || 1);
  const description = String(formData.get("description") || "");
  const ratePaise = Math.round(Number(formData.get("rate") || 0) * 100);
  const taxPercent = Number(formData.get("taxPercent") || 0);
  const taxBps = Math.round(taxPercent * 100);
  const taxable = ratePaise;
  const tax = Math.round(taxable * taxBps / 10000);
  const total = taxable + tax;

  await prisma.recurringInvoiceTemplate.create({
    data: {
      tenantId,
      partyId,
      frequency,
      dayOfMonth,
      nextDueAt: new Date(),
      lines: {
        create: [
          {
            description,
            quantity: 1,
            ratePaise,
            taxRatePercent: taxPercent,
            taxablePaise: taxable,
            taxPaise: tax,
            totalPaise: total,
          },
        ],
      },
    },
  });
  redirect("/recurring");
}

export async function toggleRecurringTemplate(id: number, isActive: boolean) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.recurringInvoiceTemplate.update({
    where: { id },
    data: { isActive },
  });
  redirect("/recurring");
}
