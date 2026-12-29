import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createVehicle(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.vehicle.create({
    data: { tenantId: session.tenant.id, number: String(formData.get("number") || ""), type: String(formData.get("type") || "") || null },
  });
  redirect("/transport");
}

export async function createDriver(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.driver.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || ""), phone: String(formData.get("phone") || "") || null },
  });
  redirect("/transport");
}

export async function createTrip(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;

  // Gap-free LR numbering: find max existing lrNumber and increment
  const lastTrip = await prisma.trip.findFirst({
    where: { tenantId, lrNumber: { not: null } },
    orderBy: { id: "desc" },
    select: { lrNumber: true },
  });

  let nextNum = 1;
  if (lastTrip?.lrNumber) {
    const match = lastTrip.lrNumber.match(/(\d+)$/);
    if (match) nextNum = Number(match[1]) + 1;
  }
  const lrNumber = `LR-${String(nextNum).padStart(4, "0")}`;

  await prisma.trip.create({
    data: {
      tenantId,
      lrNumber,
      vehicleId: Number(formData.get("vehicleId")),
      driverId: formData.get("driverId") ? Number(formData.get("driverId")) : null,
      startAt: formData.get("startAt") ? new Date(String(formData.get("startAt"))) : null,
      status: "planned",
    },
  });
  redirect("/transport");
}
