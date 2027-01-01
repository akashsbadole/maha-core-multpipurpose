import { NextResponse } from "next/server";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

export async function GET() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const [patients, appointments] = await Promise.all([
    prisma.patient.findMany({
      where: { tenantId },
      orderBy: { name: "asc" },
      take: 200,
    }),
    prisma.clinicAppointment.findMany({
      where: { tenantId },
      orderBy: { tokenNumber: "asc" },
      take: 200,
      include: { patient: true },
    }),
  ]);

  return NextResponse.json({ patients, appointments });
}

export async function POST(request: Request) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return NextResponse.json({ error: "No active tenant" }, { status: 403 });
  }

  const body = await request.json();
  const { patientId, appointmentDate, status } = body;

  const patient = await prisma.patient.findFirst({ where: { id: patientId, tenantId } });
  if (!patient) {
    return NextResponse.json({ error: "Patient not found" }, { status: 404 });
  }

  const lastToken = await prisma.clinicAppointment.findFirst({
    where: { tenantId },
    orderBy: { tokenNumber: "desc" },
    select: { tokenNumber: true },
  });
  const tokenNumber = (lastToken?.tokenNumber ?? 0) + 1;

  const appointment = await prisma.clinicAppointment.create({
    data: {
      tenantId,
      patientId,
      tokenNumber,
      status: status || "pending",
      appointmentDate: appointmentDate ? new Date(appointmentDate) : new Date(),
    },
  });

  return NextResponse.json(appointment);
}
