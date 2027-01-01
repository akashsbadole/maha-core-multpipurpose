import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createFarm, createCrop } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function AgriPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const farms = await prisma.farm.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const crops = await prisma.crop.findMany({ where: { tenantId }, orderBy: { name: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Agriculture</h1>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-2 mb-6 border p-4 rounded max-w-md">
          <form action={createFarm}>
            <input name="name" placeholder="Farm Name" className="border rounded p-2" required />
            <input name="location" placeholder="Location" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Farm</button>
          </form>
          <form action={createCrop}>
            <select name="farmId" className="border rounded p-2" required>
              <option value="">Farm</option>
              {farms.map((f) => <option key={f.id} value={f.id}>{f.name}</option>)}
            </select>
            <input name="name" placeholder="Crop" className="border rounded p-2" required />
            <input name="area" placeholder="Area" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Crop</button>
          </form>
        </div>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Farms ({farms.length})</h2>
            <ul className="text-sm space-y-1">{farms.map((f) => <li key={f.id}>{f.name}</li>)}</ul>
          </div>
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Crops ({crops.length})</h2>
            <ul className="text-sm space-y-1">{crops.map((c) => <li key={c.id}>{c.name}</li>)}</ul>
          </div>
        </div>
      </div>
    </AppShell>
  );
}
