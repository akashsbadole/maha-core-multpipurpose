"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { financialYearFor } from "@/lib/financialYear";
import { computeInvoiceTotals } from "@/lib/money";

const lineSchema = z.object({
  description: z.string().min(1, "Description is required"),
  quantity: z.coerce.number().int().positive(),
  ratePaise: z.coerce.number().nonnegative(),
  taxRatePercent: z.coerce.number().nonnegative().max(100),
});

const creditNoteSchema = z.object({
  partyId: z.coerce.number().int().positive(),
  originalInvoiceNumber: z.string().min(1, "Reference original invoice"),
  issueDate: z.string().datetime({ offset: true }).optional(),
  notes: z.string().optional(),
  lines: z.array(lineSchema).min(1),
});

export async function createCreditNote(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const raw = Object.fromEntries(formData.entries());
  const parsed = creditNoteSchema.safeParse({
    partyId: raw.partyId,
    originalInvoiceNumber: raw.originalInvoiceNumber,
    issueDate: raw.issueDate ?? undefined,
    notes: raw.notes ?? undefined,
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
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const issueDate = data.issueDate ? new Date(data.issueDate) : new Date();
  const financialYear = financialYearFor(issueDate);
  const totals = computeInvoiceTotals(data.lines);

  const prefix = session.tenant?.invoicePrefix ?? "INV";
  let sequenceNumber = 1;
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
      await tx.invoiceSequence.create({ data: { tenantId, financialYear, nextNumber: 2 } });
    }

    const invoiceNumber = `${prefix}/CN/${financialYear}/${String(sequenceNumber).padStart(4, "0")}`;

    await tx.invoice.create({
      data: {
        tenantId,
        partyId: data.partyId,
        documentType: "credit-note",
        invoiceNumber,
        financialYear,
        sequenceNumber,
        status: "issued",
        issueDate,
        currency: "INR",
        subtotalPaise: totals.subtotalPaise,
        taxPaise: totals.taxPaise,
        totalPaise: totals.totalPaise,
        notes: data.notes ?? null,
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
  });

  return { ok: true };
}

function computeLine(quantity: number, ratePaise: number, taxRatePercent: number) {
  const taxablePaise = Math.round(quantity * ratePaise);
  const taxPaise = Math.round((taxablePaise * taxRatePercent) / 100);
  return { taxablePaise, taxPaise, totalPaise: taxablePaise + taxPaise };
}