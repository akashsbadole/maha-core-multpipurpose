import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function createProject(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.project.create({
    data: { tenantId: session.tenant.id, name: String(formData.get("name") || "") },
  });
  redirect("/builder");
}

export async function createMaterial(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  await prisma.material.create({
    data: {
      tenantId: session.tenant.id,
      projectId: Number(formData.get("projectId")),
      name: String(formData.get("name") || ""),
      quantity: Number(formData.get("quantity") || 1),
      ratePaise: Math.round(Number(formData.get("rate") || 0) * 100),
    },
  });
  redirect("/builder");
}
