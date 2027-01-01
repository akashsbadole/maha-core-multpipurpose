"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const ticketSchema = z.object({
  subject: z.string().min(1, "Subject is required"),
  body: z.string().min(1, "Description is required"),
  priority: z.enum(["low", "normal", "high", "urgent"]).default("normal"),
});

export async function createTicket(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = ticketSchema.safeParse({
    subject: formData.get("subject"),
    body: formData.get("body"),
    priority: formData.get("priority"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const ticket = await prisma.supportTicket.create({
    data: {
      tenantId,
      subject: data.subject,
      body: data.body,
      priority: data.priority,
      status: "open",
    },
  });

  return { ok: true, ticketId: ticket.id };
}

export async function listTickets(tenantId: number) {
  return prisma.supportTicket.findMany({
    where: { tenantId },
    orderBy: { createdAt: "desc" },
    take: 100,
    include: { replies: { select: { id: true } } },
  });
}

export async function addReply(ticketId: number, body: string) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const ticket = await prisma.supportTicket.findFirst({ where: { id: ticketId, tenantId } });
  if (!ticket) return { error: "Ticket not found" };

  await prisma.supportReply.create({
    data: { ticketId, userId: session.user.id, body },
  });

  await prisma.supportTicket.update({
    where: { id: ticketId },
    data: { status: ticket.status === "closed" ? "open" : ticket.status, updatedAt: new Date() },
  });

  return { ok: true };
}

export async function closeTicket(ticketId: number) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  await prisma.supportTicket.updateMany({
    where: { id: ticketId, tenantId },
    data: { status: "closed" },
  });

  return { ok: true };
}
