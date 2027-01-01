"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { financialYearFor } from "@/lib/financialYear";
import { computeInvoiceTotals } from "@/lib/money";

const productSchema = z.object({
  name: z.string().min(1, "Name is required"),
  hsnSac: z.string().optional(),
  unit: z.string().default("pcs"),
  stockQty: z.coerce.number().int().default(0),
  minStock: z.coerce.number().int().default(0),
});

export async function createProduct(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = productSchema.safeParse({
    name: formData.get("name"),
    hsnSac: formData.get("hsnSac"),
    unit: formData.get("unit"),
    stockQty: formData.get("stockQty"),
    minStock: formData.get("minStock"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  const product = await prisma.product.create({
    data: {
      tenantId,
      name: data.name,
      hsnSac: data.hsnSac || null,
      unit: data.unit,
      stockQty: data.stockQty,
      minStock: data.minStock,
    },
  });

  return { ok: true, productId: product.id };
}

export async function listProducts(tenantId: number) {
  return prisma.product.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 200,
  });
}

const lineSchema = z.object({
  description: z.string().min(1),
  productId: z.coerce.number().int().optional(),
  quantity: z.coerce.number().int().positive(),
  ratePaise: z.coerce.number().nonnegative(),
  taxRatePercent: z.coerce.number().nonnegative().max(100),
});

const retailSaleSchema = z.object({
  partyId: z.coerce.number().int().optional(),
  paymentMode: z.enum(["cash", "upi", "bank", "card", "udhari", "promise"]).default("cash"),
  lines: z.array(lineSchema).min(1),
});

export async function createRetailSale(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const raw = Object.fromEntries(formData.entries());
  const parsed = retailSaleSchema.safeParse({
    partyId: raw.partyId ? Number(raw.partyId) : undefined,
    paymentMode: raw.paymentMode,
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
  const issueDate = new Date();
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
      await tx.invoiceSequence.create({ data: { tenantId, financialYear, nextNumber: 2 } });
    }

    invoiceNumber = `${prefix}/${financialYear}/${String(sequenceNumber).padStart(4, "0")}`;

    await tx.retailSale.create({
      data: {
        tenantId,
        partyId: data.partyId ?? null,
        invoiceNumber,
        financialYear,
        sequenceNumber,
        status: data.paymentMode === "cash" ? "paid" : "udhari",
        totalPaise: totals.totalPaise,
        items: {
          create: data.lines.map((line) => ({
            productId: line.productId ?? null,
            description: line.description,
            quantity: line.quantity,
            ratePaise: line.ratePaise,
            taxRateBps: Math.round(line.taxRatePercent * 100),
            taxablePaise: Math.round(line.quantity * line.ratePaise),
            taxPaise: Math.round((Math.round(line.quantity * line.ratePaise) * line.taxRatePercent) / 100),
            totalPaise: Math.round(line.quantity * line.ratePaise) + Math.round((Math.round(line.quantity * line.ratePaise) * line.taxRatePercent) / 100),
          })),
        },
      },
    });
  });

  return { ok: true, invoiceNumber };
}

export async function listRetailSales(tenantId: number) {
  return prisma.retailSale.findMany({
    where: { tenantId },
    orderBy: { createdAt: "desc" },
    take: 200,
    include: { party: true },
  });
}
