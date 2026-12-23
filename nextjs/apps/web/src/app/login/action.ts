"use server";

import { redirect } from "next/navigation";
import { createSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { verifyPassword } from "@/lib/auth";

export async function login(_prevState: { error?: string } | null, formData: FormData) {
  const phone = String(formData.get("phone") ?? "").trim();
  const password = String(formData.get("password") ?? "");

  if (!phone || !password) {
    return { error: "Phone and password are required" };
  }

  const user = await prisma.user.findUnique({
    where: { phone },
    include: { tenant: true },
  });

  if (!user || !user.isActive) {
    return { error: "Invalid phone or password" };
  }

  if (!(await verifyPassword(password, user.passwordHash))) {
    return { error: "Invalid phone or password" };
  }

  await createSession(user.id, user.tenantId ?? null);
  redirect("/dashboard");
}