import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createStudent(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;
  await prisma.student.create({
    data: {
      tenantId,
      name: String(formData.get("name") || ""),
      phone: String(formData.get("phone") || "") || null,
      email: String(formData.get("email") || "") || null,
    },
  });
  redirect("/coaching");
}

export async function createCourse(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;
  await prisma.course.create({
    data: {
      tenantId,
      name: String(formData.get("name") || ""),
      description: String(formData.get("description") || "") || null,
      feePaise: Math.round(Number(formData.get("fee") || 0) * 100),
      durationMonths: Number(formData.get("duration") || 1),
    },
  });
  redirect("/coaching");
}
