"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const paymentSchema = z.object({
  partyId: z.coerce.number().int().positive("Select a customer"),
  invoiceId: z.coerce.number().int().optional(),
  amountPaise: z.coerce.number().positive("Amount must be positive"),
  method: z.enum(["cash", "upi", "bank", "card", "other"]).default("cash"),
  paidAt: z.string().datetime({ offset: true }).optional(),
  notes: z.string().optional(),
});

export async function recordPayment(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = paymentSchema.safeParse({
    partyId: formData.get("partyId"),
    invoiceId: formData.get("invoiceId") || undefined,
    amountPaise: formData.get("amountPaise"),
    method: formData.get("method"),
    paidAt: formData.get("paidAt"),
    notes: formData.get("notes"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const paidAt = data.paidAt ? new Date(data.paidAt) : new Date();

  return prisma.$transaction(async (tx) => {
    const payment = await tx.payment.create({
      data: {
        tenantId,
        partyId: data.partyId,
        invoiceId: data.invoiceId ?? null,
        amountPaise: data.amountPaise,
        method: data.method,
        paidAt,
        notes: data.notes ?? null,
      },
    });

    if (data.invoiceId) {
      const invoice = await tx.invoice.findUnique({
        where: { id: data.invoiceId },
        select: { totalPaise: true, tenantId: true },
      });
      if (invoice && invoice.tenantId === tenantId) {
        const existingPaid = await tx.payment.aggregate({
          where: { invoiceId: data.invoiceId },
          _sum: { amountPaise: true },
        });
        const totalPaid = (existingPaid._sum.amountPaise ?? 0) + payment.amountPaise;
        await tx.invoice.update({
          where: { id: data.invoiceId },
          data: { status: totalPaid >= invoice.totalPaise ? "paid" : "partial" },
        });
      }
    }

    return { ok: true };
  });
}

export async function deletePayment(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const id = Number(formData.get("id"));
  if (!id) return { error: "Invalid id" };

  const payment = await prisma.payment.findFirst({ where: { id, tenantId } });
  if (!payment) return { error: "Payment not found" };

  await prisma.payment.delete({ where: { id } });
  await prisma.auditLog.create({
    data: {
      tenantId,
      userId: session.user.id,
      action: "payment.deleted",
      entityType: "Payment",
      entityId: id,
      metadata: JSON.stringify({ amountPaise: payment.amountPaise }),
    },
  });

  return { ok: true };
}

export async function updatePayment(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const id = Number(formData.get("id"));
  if (!id) return { error: "Invalid id" };

  const parsed = paymentSchema.safeParse({
    partyId: formData.get("partyId"),
    invoiceId: formData.get("invoiceId") || undefined,
    amountPaise: formData.get("amountPaise"),
    method: formData.get("method"),
    paidAt: formData.get("paidAt"),
    notes: formData.get("notes"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const paidAt = data.paidAt ? new Date(data.paidAt) : new Date();

  const payment = await prisma.payment.findFirst({ where: { id, tenantId } });
  if (!payment) return { error: "Payment not found" };

  await prisma.payment.update({
    where: { id },
    data: {
      partyId: data.partyId,
      invoiceId: data.invoiceId ?? null,
      amountPaise: data.amountPaise,
      method: data.method,
      paidAt,
      notes: data.notes ?? null,
    },
  });

  await prisma.auditLog.create({
    data: {
      tenantId,
      userId: session.user.id,
      action: "payment.updated",
      entityType: "Payment",
      entityId: id,
      metadata: JSON.stringify({ amountPaise: data.amountPaise }),
    },
  });

  return { ok: true };
}

export async function listPayments(tenantId: number) {
  return prisma.payment.findMany({
    where: { tenantId },
    orderBy: { paidAt: "desc" },
    take: 200,
    include: { party: true, invoice: true },
  });
}
