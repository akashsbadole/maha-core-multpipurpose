import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export async function toggleCatalogPublished(formData: FormData) {
  const session = await requireSession();
  if (!session.tenant?.id) redirect("/login");
  const published = formData.get("published") === "on";
  await prisma.tenant.update({
    where: { id: session.tenant.id },
    data: { catalogPublished: published },
  });
  redirect("/admin");
}
