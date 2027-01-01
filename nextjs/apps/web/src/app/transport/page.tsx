import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createVehicle, createDriver } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function TransportPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const vehicles = await prisma.vehicle.findMany({ where: { tenantId }, orderBy: { number: "asc" } });
  const drivers = await prisma.driver.findMany({ where: { tenantId }, orderBy: { name: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Transport</h1>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 border p-4 rounded max-w-md">
          <form action={createVehicle}>
            <input name="number" placeholder="Vehicle No" className="border rounded p-2" required />
            <input name="type" placeholder="Type" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Vehicle</button>
          </form>
          <form action={createDriver}>
            <input name="name" placeholder="Driver Name" className="border rounded p-2" required />
            <input name="phone" placeholder="Phone" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Driver</button>
          </form>
        </div>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Vehicles ({vehicles.length})</h2>
            <ul className="text-sm space-y-1">{vehicles.map((v) => <li key={v.id}>{v.number}</li>)}</ul>
          </div>
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Drivers ({drivers.length})</h2>
            <ul className="text-sm space-y-1">{drivers.map((d) => <li key={d.id}>{d.name}</li>)}</ul>
          </div>
        </div>
      </div>
    </AppShell>
  );
}
