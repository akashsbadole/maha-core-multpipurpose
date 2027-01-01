import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createPhotoClient, createShoot } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function PhotographerPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const clients = await prisma.photoClient.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const shoots = await prisma.shoot.findMany({ where: { tenantId }, orderBy: { createdAt: "desc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Photographer</h1>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-2 mb-6 border p-4 rounded max-w-md">
          <form action={createPhotoClient}>
            <input name="name" placeholder="Client" className="border rounded p-2" required />
            <input name="phone" placeholder="Phone" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Client</button>
          </form>
          <form action={createShoot}>
            <select name="clientId" className="border rounded p-2" required>
              <option value="">Client</option>
              {clients.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
            <input type="datetime-local" name="eventDate" className="border rounded p-2" required />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Book Shoot</button>
          </form>
        </div>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Shoots ({shoots.length})</h2>
          <ul className="text-sm space-y-1">{shoots.map((s) => <li key={s.id}>{s.eventDate ? s.eventDate.toLocaleDateString() : "—"} · {s.status}</li>)}</ul>
        </div>
      </div>
    </AppShell>
  );
}
