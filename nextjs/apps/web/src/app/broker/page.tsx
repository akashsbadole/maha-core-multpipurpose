import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createBrokerLead, createBrokerProperty } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function BrokerPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const leads = await prisma.brokerLead.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const properties = await prisma.brokerProperty.findMany({ where: { tenantId }, orderBy: { title: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Broker</h1>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 border p-4 rounded max-w-md">
          <form action={createBrokerLead}>
            <input name="name" placeholder="Lead Name" className="border rounded p-2" required />
            <input name="phone" placeholder="Phone" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Lead</button>
          </form>
          <form action={createBrokerProperty}>
            <input name="title" placeholder="Property Title" className="border rounded p-2" required />
            <input type="number" step="0.01" name="price" placeholder="Price" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Property</button>
          </form>
        </div>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Leads ({leads.length})</h2>
            <ul className="text-sm space-y-1">{leads.map((l) => <li key={l.id}>{l.name}</li>)}</ul>
          </div>
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Properties ({properties.length})</h2>
            <ul className="text-sm space-y-1">{properties.map((p) => <li key={p.id}>{p.title}</li>)}</ul>
          </div>
        </div>
      </div>
    </AppShell>
  );
}
