import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createTailorCustomer } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function TailorPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const customers = await prisma.tailorCustomer.findMany({ where: { tenantId }, orderBy: { name: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Tailor</h1>
        <form action={createTailorCustomer} className="border p-4 rounded space-y-2 mb-6 max-w-md">
          <input name="name" placeholder="Customer Name" className="border rounded p-2 w-full" required />
          <input name="phone" placeholder="Phone" className="border rounded p-2 w-full" />
          <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Customer</button>
        </form>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Customers ({customers.length})</h2>
          <ul className="text-sm space-y-1">
            {customers.map((c) => <li key={c.id}>{c.name} {c.phone && `· ${c.phone}`}</li>)}
          </ul>
        </div>
      </div>
    </AppShell>
  );
}
