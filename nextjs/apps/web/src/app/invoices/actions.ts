"use server";

import { z } from "zod";
import { redirect } from "next/navigation";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { financialYearFor } from "@/lib/financialYear";
import { computeInvoiceTotals, computeLine } from "@/lib/money";

const lineSchema = z.object({
  description: z.string().min(1, "Description is required"),
  quantity: z.coerce.number().int().positive("Quantity must be positive"),
  ratePaise: z.coerce.number().nonnegative("Rate must not be negative"),
  taxRatePercent: z.coerce.number().nonnegative().max(100, "Tax rate must not exceed 100"),
});

const createInvoiceSchema = z.object({
  partyId: z.coerce.number().int().positive("Select a customer"),
  documentType: z.enum(["invoice", "quote", "proforma", "credit-note"]).default("invoice"),
  issueDate: z.string().optional(),
  dueDate: z.string().optional(),
  notes: z.string().optional(),
  isTaxInclusive: z.boolean().default(false),
  lines: z.array(lineSchema).min(1, "Add at least one line item"),
});

export type CreateInvoiceInput = z.infer<typeof createInvoiceSchema>;

export async function createInvoice(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return { ok: false, error: "No active tenant" } as const;
  }

  const raw = Object.fromEntries(formData.entries());
  const parsed = createInvoiceSchema.safeParse({
    partyId: raw.partyId,
    documentType: raw.documentType ?? "invoice",
    issueDate: raw.issueDate ?? undefined,
    dueDate: raw.dueDate ?? undefined,
    notes: raw.notes ?? undefined,
    isTaxInclusive: String(raw.isTaxInclusive) === "on",
    lines: (Array.isArray(raw.lines) ? raw.lines : [raw.lines]).map((line: unknown) => {
      if (typeof line !== "string") return line;
      try {
        return JSON.parse(line);
      } catch {
        return line;
      }
    }),
  });

  if (!parsed.success) {
    return {
      ok: false,
      error: "Validation failed",
      fieldErrors: parsed.error.flatten().fieldErrors,
    } as const;
  }

  const data = parsed.data;
  const issueDate = data.issueDate ? new Date(data.issueDate) : new Date();
  const financialYear = financialYearFor(issueDate);

  const totals = computeInvoiceTotals(data.lines);

  let sequenceNumber = 1;
  let invoiceNumber = "";
  const prefix = session.tenant?.invoicePrefix ?? "INV";
  await prisma.$transaction(async (tx) => {
    const seqs = await tx.invoiceSequence.findMany({
      where: { tenantId, financialYear },
      take: 1,
    });
    const seq = seqs[0];
    if (seq) {
      sequenceNumber = seq.nextNumber;
      await tx.invoiceSequence.update({
        where: { id: seq.id },
        data: { nextNumber: { increment: 1 } },
      });
    } else {
      await tx.invoiceSequence.create({
        data: { tenantId, financialYear, nextNumber: 2 },
      });
    }

    invoiceNumber = `${prefix}/${financialYear}/${String(sequenceNumber).padStart(4, "0")}`;

    const invoice = await tx.invoice.create({
      data: {
        tenantId,
        partyId: data.partyId,
        documentType: data.documentType,
        invoiceNumber,
        financialYear,
        sequenceNumber,
        status: "issued",
        issueDate,
        dueDate: data.dueDate ? new Date(data.dueDate) : null,
        currency: "INR",
        subtotalPaise: totals.subtotalPaise,
        taxPaise: totals.taxPaise,
        totalPaise: totals.totalPaise,
        notes: data.notes ?? null,
        isTaxInclusive: data.isTaxInclusive,
        items: {
          create: data.lines.map((line) => ({
            description: line.description,
            quantity: line.quantity,
            ratePaise: line.ratePaise,
            taxRateBps: Math.round(line.taxRatePercent * 100),
            ...computeLine(line.quantity, line.ratePaise, line.taxRatePercent),
          })),
        },
      },
    });

    await tx.auditLog.create({
      data: {
        tenantId,
        userId: session.user.id,
        action: "invoice.created",
        entityType: "Invoice",
        entityId: invoice.id,
        metadata: JSON.stringify({ invoiceNumber, documentType: data.documentType, totalPaise: totals.totalPaise }),
      },
    });

    return { invoiceId: invoice.id };
  });

  redirect(`/invoices/${invoiceNumber}`);
}

export async function voidInvoice(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return;

  const invoiceNumber = String(formData.get("invoiceNumber") ?? "");
  const invoice = await prisma.invoice.findFirst({ where: { invoiceNumber, tenantId } });
  if (!invoice) return;
  if (invoice.status === "cancelled") return;

  await prisma.invoice.update({ where: { id: invoice.id }, data: { status: "cancelled" } });
  await prisma.auditLog.create({
    data: {
      tenantId,
      userId: session.user.id,
      action: "invoice.voided",
      entityType: "Invoice",
      entityId: invoice.id,
      metadata: JSON.stringify({ invoiceNumber }),
    },
  });

  redirect(`/invoices/${invoiceNumber}`);
}

export async function convertToInvoice(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return;

  const invoiceNumber = String(formData.get("invoiceNumber") ?? "");
  const invoice = await prisma.invoice.findFirst({ where: { invoiceNumber, tenantId } });
  if (!invoice) return;

  await prisma.invoice.update({ where: { id: invoice.id }, data: { documentType: "invoice", status: "issued" } });
  await prisma.auditLog.create({
    data: {
      tenantId,
      userId: session.user.id,
      action: "invoice.converted",
      entityType: "Invoice",
      entityId: invoice.id,
      metadata: JSON.stringify({ invoiceNumber }),
    },
  });

  redirect(`/invoices/${invoiceNumber}`);
}
