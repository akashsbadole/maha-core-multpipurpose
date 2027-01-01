import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createSalonCustomer, createSalonAppointment } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function SalonPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const customers = await prisma.salonCustomer.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const appointments = await prisma.salonAppointment.findMany({ where: { tenantId }, orderBy: { startAt: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Salon</h1>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-2 mb-6 border p-4 rounded max-w-md">
          <form action={createSalonCustomer}>
            <input name="name" placeholder="Customer" className="border rounded p-2" required />
            <input name="phone" placeholder="Phone" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Customer</button>
          </form>
          <form action={createSalonAppointment}>
            <select name="customerId" className="border rounded p-2" required>
              <option value="">Customer</option>
              {customers.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
            <input name="service" placeholder="Service" className="border rounded p-2" required />
            <input type="datetime-local" name="startAt" className="border rounded p-2" required />
            <input type="datetime-local" name="endAt" className="border rounded p-2" required />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Book</button>
          </form>
        </div>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Appointments ({appointments.length})</h2>
          <ul className="text-sm space-y-1">
            {appointments.map((a) => <li key={a.id}>{a.service} · {a.startAt.toLocaleString()} · {a.status}</li>)}
            {appointments.length === 0 && <li className="text-gray-500">No appointments.</li>}
          </ul>
        </div>
      </div>
    </AppShell>
  );
}
