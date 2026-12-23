import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createSalonCustomer(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.salonCustomer.create({
    data: {
      tenantId: session.tenant.id,
      name: String(formData.get("name") || ""),
      phone: String(formData.get("phone") || "") || null,
    },
  });
  redirect("/salon");
}

export async function createSalonAppointment(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.salonAppointment.create({
    data: {
      tenantId: session.tenant.id,
      customerId: Number(formData.get("customerId")),
      service: String(formData.get("service") || ""),
      startAt: new Date(String(formData.get("startAt") || new Date().toISOString())),
      endAt: new Date(String(formData.get("endAt") || new Date().toISOString())),
    },
  });
  redirect("/salon");
}
