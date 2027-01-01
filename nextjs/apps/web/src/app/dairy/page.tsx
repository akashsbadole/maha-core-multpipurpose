import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createCattle } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function DairyPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const cattle = await prisma.cattle.findMany({ where: { tenantId }, orderBy: { tag: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Dairy</h1>
        <form action={createCattle} className="border p-4 rounded space-y-2 mb-6 max-w-md">
          <input name="tag" placeholder="Cattle Tag" className="border rounded p-2" required />
          <input name="breed" placeholder="Breed" className="border rounded p-2" />
          <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Cattle</button>
        </form>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Cattle ({cattle.length})</h2>
          <ul className="text-sm space-y-1">{cattle.map((c) => <li key={c.id}>{c.tag} · {c.breed ?? "—"}</li>)}</ul>
        </div>
      </div>
    </AppShell>
  );
}
