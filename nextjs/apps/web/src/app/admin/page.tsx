import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { toggleCatalogPublished } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function AdminPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenant = await prisma.tenant.findUnique({ where: { id: session.tenant.id } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Admin</h1>
        <form action={toggleCatalogPublished} className="border p-4 rounded max-w-md space-y-2">
          <label className="flex items-center gap-2">
            <input type="checkbox" name="published" defaultChecked={tenant?.catalogPublished ?? false} />
            <span>Publish catalogue publicly</span>
          </label>
          <button className="bg-indigo-600 text-white px-4 py-2 rounded">Save</button>
        </form>
        <p className="mt-4 text-sm text-gray-500">
          Status: {tenant?.catalogPublished ? "Published" : "Not published"}
        </p>
      </div>
    </AppShell>
  );
}
