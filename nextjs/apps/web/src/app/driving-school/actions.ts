import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createDrivingStudent(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.drivingStudent.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || ""), phone: String(formData.get("phone") || "") || null, licenseNo: String(formData.get("licenseNo") || "") || null },
  });
  redirect("/driving-school");
}

export async function createDrivingLesson(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.drivingLesson.create({
    data: { tenantId: session.tenant.id, studentId: Number(formData.get("studentId")), scheduledAt: new Date(String(formData.get("scheduledAt") || new Date().toISOString())) },
  });
  redirect("/driving-school");
}
