import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createSocietyMember, createSocietyMaintenance } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function SocietyPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const members = await prisma.societyMember.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const maintenance = await prisma.societyMaintenance.findMany({ where: { tenantId }, orderBy: { createdAt: "desc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Society</h1>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-2 mb-6 border p-4 rounded max-w-md">
          <form action={createSocietyMember}>
            <input name="name" placeholder="Member" className="border rounded p-2" required />
            <input name="flatNo" placeholder="Flat No" className="border rounded p-2" />
            <input name="phone" placeholder="Phone" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Member</button>
          </form>
          <form action={createSocietyMaintenance}>
            <select name="memberId" className="border rounded p-2" required>
              <option value="">Member</option>
              {members.map((m) => <option key={m.id} value={m.id}>{m.name}</option>)}
            </select>
            <input type="number" step="0.01" name="amount" placeholder="Amount" className="border rounded p-2" required />
            <input name="month" placeholder="Month" className="border rounded p-2" required />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Maintenance</button>
          </form>
        </div>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Maintenance ({maintenance.length})</h2>
          <ul className="text-sm space-y-1">{maintenance.map((m) => <li key={m.id}>{m.month} · ₹{(m.amountPaise/100).toFixed(2)} · {m.status}</li>)}</ul>
        </div>
      </div>
    </AppShell>
  );
}
