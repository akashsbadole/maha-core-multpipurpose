import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createEvent(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;

  const date = new Date(String(formData.get("date") || new Date().toISOString()));
  const slot = String(formData.get("slot") || "").trim() || null;
  const capacity = Number(formData.get("capacity") || 0);

  // Slot conflict prevention: same date + same slot already exists
  if (slot) {
    const existing = await prisma.event.findFirst({
      where: { tenantId, date, slot },
    });
    if (existing) {
      throw new Error("Slot already booked for this date and time");
    }
  }

  await prisma.event.create({
    data: {
      tenantId,
      title: String(formData.get("title") || ""),
      date,
      slot,
      capacity,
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
