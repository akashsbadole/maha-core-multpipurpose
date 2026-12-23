import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createEvent(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.event.create({
    data: {
      tenantId: session.tenant.id,
      title: String(formData.get("title") || ""),
      date: new Date(String(formData.get("date") || new Date().toISOString())),
      location: String(formData.get("location") || "") || null,
    },
  });
  redirect("/events");
}

export async function addEventAttendee(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.eventAttendee.create({
    data: {
      tenantId: session.tenant.id,
      eventId: Number(formData.get("eventId")),
      name: String(formData.get("name") || ""),
      phone: String(formData.get("phone") || "") || null,
    },
  });
  redirect("/events");
}
