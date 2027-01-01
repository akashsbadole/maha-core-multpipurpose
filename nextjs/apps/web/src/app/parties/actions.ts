"use server";

import { z } from "zod";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";

const partySchema = z.object({
  name: z.string().min(1, "Name is required"),
  phone: z.string().optional().or(z.literal("")),
  email: z.string().email("Invalid email").optional().or(z.literal("")),
  address: z.string().optional(),
  gstin: z.string().optional(),
  openingBalancePaise: z.coerce.number().default(0),
});

export type PartyInput = z.infer<typeof partySchema>;

export async function createParty(formData: FormData) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return { error: "No active tenant" };

  const parsed = partySchema.safeParse({
    name: formData.get("name"),
    phone: formData.get("phone"),
    email: formData.get("email"),
    address: formData.get("address"),
    gstin: formData.get("gstin"),
    openingBalancePaise: formData.get("openingBalancePaise"),
  });

  if (!parsed.success) {
    return { error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors };
  }

  const data = parsed.data;
  await prisma.party.create({
    data: {
      tenantId,
      name: data.name,
      phone: data.phone || null,
      email: data.email || null,
      address: data.address || null,
      gstin: data.gstin || null,
      openingBalancePaise: data.openingBalancePaise,
    },
  });

  return { ok: true };
}

export async function listParties(tenantId: number) {
  return prisma.party.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 200,
    include: {
      _count: { select: { invoices: true, payments: true } },
    },
  });
}
