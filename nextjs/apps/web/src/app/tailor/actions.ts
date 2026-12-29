import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createTailorCustomer(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;
  await prisma.tailorCustomer.create({
    data: {
      tenantId,
      name: String(formData.get("name") || ""),
      phone: String(formData.get("phone") || "") || null,
    },
  });
  redirect("/tailor");
}

export async function createTailorOrder(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;

  const quantity = Number(formData.get("quantity") || 1);
  const pieceRatePaise = Math.round(Number(formData.get("pieceRate") || 0) * 100);
  const totalPaise = quantity * pieceRatePaise;

  await prisma.tailorOrder.create({
    data: {
      tenantId,
      customerId: Number(formData.get("customerId")),
      description: String(formData.get("description") || ""),
      quantity,
      pieceRatePaise,
      totalPaise,
      dueDate: formData.get("dueDate") ? new Date(String(formData.get("dueDate"))) : null,
    },
  });
  redirect("/tailor");
}
