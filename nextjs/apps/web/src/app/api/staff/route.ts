import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import { prisma } from "@/lib/prisma";
import bcrypt from "bcryptjs";

export async function GET() {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number; tenantId?: number } | undefined);
  const tenantId = user?.tenantId;
  if (!tenantId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const staff = await prisma.user.findMany({
    where: { tenantId, id: { not: user.id } },
    select: { id: true, name: true, email: true, role: true, isActive: true },
    orderBy: { createdAt: "desc" },
  });

  return NextResponse.json({ users: staff });
}

export async function POST(request: NextRequest) {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number; tenantId?: number } | undefined);
  const tenantId = user?.tenantId;
  if (!tenantId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const body = await request.json();
  const { name, email, password } = body;
  if (!name || !email || !password) {
    return NextResponse.json({ error: "Name, email and password are required" }, { status: 400 });
  }
  if (password.length < 8) {
    return NextResponse.json({ error: "Password must be at least 8 characters" }, { status: 400 });
  }

  const phone = String(email).replace(/\D/g, "");
  if (!phone) {
    return NextResponse.json({ error: "Email is required" }, { status: 400 });
  }

  const passwordHash = await bcrypt.hash(password, 10);
  try {
    const staff = await prisma.user.create({
      data: {
        tenantId,
        name,
        email,
        phone,
        passwordHash,
        role: "staff",
        isActive: true,
      },
      select: { id: true, name: true, email: true, role: true, isActive: true },
    });
    return NextResponse.json({ user: staff });
  } catch {
    return NextResponse.json({ error: "Could not create staff" }, { status: 500 });
  }
}
