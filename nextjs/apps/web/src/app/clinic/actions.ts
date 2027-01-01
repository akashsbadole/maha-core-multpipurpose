"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const patientSchema = z.object({
  name: z.string().min(1, "Name is required"),
  phone: z.string().optional(),
  age: z.coerce.number().int().nonnegative().optional(),
  gender: z.string().optional(),
  address: z.string().optional(),
});

export async function createPatient(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = patientSchema.safeParse({
    name: formData.get("name"),
    phone: formData.get("phone"),
    age: formData.get("age"),
    gender: formData.get("gender"),
    address: formData.get("address"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const patient = await prisma.patient.create({
    data: {
      tenantId,
      name: data.name,
      phone: data.phone || null,
      age: data.age ?? null,
      gender: data.gender || null,
      address: data.address || null,
    },
  });

  return { ok: true, patientId: patient.id };
}

export async function listPatients(tenantId: number) {
  return prisma.patient.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 200,
    include: {
      _count: { select: { appointments: true } },
    },
  });
}

const appointmentSchema = z.object({
  patientId: z.coerce.number().int().positive(),
  appointmentDate: z.string().datetime({ offset: true }).optional(),
  status: z.enum(["pending", "completed", "cancelled"]).default("pending"),
});

export async function createAppointment(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = appointmentSchema.safeParse({
    patientId: formData.get("patientId"),
    appointmentDate: formData.get("appointmentDate"),
    status: formData.get("status"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const patient = await prisma.patient.findFirst({ where: { id: data.patientId, tenantId } });
  if (!patient) return { error: "Patient not found" };

  // Duplicate prevention: check if patient already has a pending appointment today
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const tomorrow = new Date(today);
  tomorrow.setDate(tomorrow.getDate() + 1);

  const existing = await prisma.clinicAppointment.findFirst({
    where: {
      tenantId,
      patientId: data.patientId,
      status: "pending",
      appointmentDate: { gte: today, lt: tomorrow },
    },
  });

  if (existing) {
    return { error: "Patient already has a pending appointment today", tokenNumber: existing.tokenNumber };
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
      patientId: data.patientId,
      tokenNumber,
      status: data.status,
      appointmentDate: data.appointmentDate ? new Date(data.appointmentDate) : new Date(),
    },
  });

  return { ok: true, appointmentId: appointment.id, tokenNumber };
}

export async function listAppointments(tenantId: number) {
  return prisma.clinicAppointment.findMany({
    where: { tenantId },
    orderBy: { tokenNumber: "asc" },
    take: 200,
    include: { patient: true },
  });
}

export async function markAppointmentDone(appointmentId: number) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  await prisma.clinicAppointment.updateMany({
    where: { id: appointmentId, tenantId },
    data: { status: "completed" },
  });

  return { ok: true };
}

export async function createVisit(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const patientId = Number(formData.get("patientId"));
  const appointmentId = Number(formData.get("appointmentId") || 0);
  const diagnosis = String(formData.get("diagnosis") || "");
  const prescription = String(formData.get("prescription") || "");
  const notes = String(formData.get("notes") || "");
  const feePaise = Math.round(Number(formData.get("fee") || 0) * 100);

  if (!patientId) return { error: "Patient is required" };

  const patient = await prisma.patient.findFirst({ where: { id: patientId, tenantId } });
  if (!patient) return { error: "Patient not found" };

  const visit = await prisma.clinicVisit.create({
    data: {
      tenantId,
      patientId,
      appointmentId: appointmentId || null,
      diagnosis: diagnosis || null,
      prescription: prescription || null,
      notes: notes || null,
      feePaise,
    },
  });

  if (appointmentId) {
    await markAppointmentDone(appointmentId);
  }

  return { ok: true, visitId: visit.id };
}
