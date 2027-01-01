import { NextRequest, NextResponse } from "next/server";
import { z } from "zod";
import { prisma } from "@/lib/prisma";
import bcrypt from "bcryptjs";

const registerSchema = z.object({
  businessName: z.string().min(1).max(120),
  businessType: z.string().min(1),
  name: z.string().min(1).max(80),
  phone: z.string().min(1),
  email: z.string().email().optional().nullable(),
  password: z.string().min(8),
});

const TENANT_TYPES = ["retail", "pharmacy", "clinic", "coaching", "gym", "tailor", "events", "salon", "agri", "dairy", "transport", "builder", "photographer", "broker", "driving_school", "society"];

export async function POST(request: NextRequest) {
  const body = await request.json();
  const parsed = registerSchema.safeParse(body);
  if (!parsed.success) {
    return NextResponse.json({ error: "Validation failed", fieldErrors: parsed.error.flatten().fieldErrors }, { status: 400 });
  }

  const data = parsed.data;
  if (!TENANT_TYPES.includes(data.businessType)) {
    return NextResponse.json({ error: "Invalid business type" }, { status: 400 });
  }

  // Check phone uniqueness
  const existingUser = await prisma.user.findUnique({ where: { phone: data.phone } });
  if (existingUser) {
    return NextResponse.json({ error: "Phone already registered" }, { status: 409 });
  }

  // Check email uniqueness
  if (data.email) {
    const existingEmail = await prisma.user.findFirst({ where: { email: data.email } });
    if (existingEmail) {
      return NextResponse.json({ error: "Email already registered" }, { status: 409 });
    }
  }

  const passwordHash = await bcrypt.hash(data.password, 12);
  const slug = (data.businessName.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "") || "biz") + "-" + Math.random().toString(36).slice(2, 7);

  const trialEndsAt = new Date(Date.now() + 30 * 24 * 60 * 60 * 1000);

  const user = await prisma.$transaction(async (tx) => {
    const tenant = await tx.tenant.create({
      data: {
        name: data.businessName,
        slug,
        businessType: data.businessType,
        phone: data.phone,
        trialEndsAt,
      },
    });

    return tx.user.create({
      data: {
        tenantId: tenant.id,
        name: data.name,
        phone: data.phone,
        email: data.email ?? null,
        role: "owner",
        passwordHash,
      },
    });
  });

  return NextResponse.json({ ok: true, userId: user.id }, { status: 201 });
}