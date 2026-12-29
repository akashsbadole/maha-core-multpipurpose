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

export async function calculateProRataFee(courseId: number, joinDate?: string) {
  const course = await prisma.course.findUnique({ where: { id: courseId } });
  if (!course) return null;

  const join = joinDate ? new Date(joinDate) : new Date();
  const durationMonths = course.durationMonths || 1;

  // Pro-rata: if joining mid-month, charge partial month; remaining full months
  const daysInMonth = 30;
  const daysRemaining = Math.max(0, daysInMonth - join.getDate() + 1);
  const partialMonth = daysRemaining / daysInMonth;
  const remainingFullMonths = Math.max(0, durationMonths - 1);
  const billableMonths = remainingFullMonths + partialMonth;

  const monthlyFee = course.feePaise / durationMonths;
  const proRataPaise = Math.round(monthlyFee * billableMonths);

  return {
    courseId,
    courseName: course.name,
    fullFeePaise: course.feePaise,
    proRataPaise,
    billableMonths,
  };
}

export async function createEnrollment(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const tenantId = session.tenant.id;

  const studentId = Number(formData.get("studentId"));
  const courseId = Number(formData.get("courseId"));
  const joinDate = String(formData.get("joinDate") || "");

  const pricing = await calculateProRataFee(courseId, joinDate || undefined);

  await prisma.enrollment.create({
    data: {
      tenantId,
      studentId,
      courseId,
      feePaidPaise: pricing?.proRataPaise ?? 0,
      startDate: joinDate ? new Date(joinDate) : new Date(),
    },
  });
  redirect("/coaching");
}
