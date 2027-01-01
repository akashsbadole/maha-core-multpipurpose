import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createGymMember, createGymPlan } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function GymPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const members = await prisma.gymMember.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const plans = await prisma.gymPlan.findMany({ where: { tenantId }, orderBy: { name: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Gym</h1>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
          <form action={createGymMember} className="border p-4 rounded space-y-2">
            <h2 className="font-semibold">Add Member</h2>
            <input name="name" placeholder="Name" className="border rounded p-2 w-full" required />
            <input name="phone" placeholder="Phone" className="border rounded p-2 w-full" />
            <input name="email" placeholder="Email" className="border rounded p-2 w-full" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add</button>
          </form>
          <form action={createGymPlan} className="border p-4 rounded space-y-2">
            <h2 className="font-semibold">Add Plan</h2>
            <input name="name" placeholder="Name" className="border rounded p-2 w-full" required />
            <input type="number" step="0.01" name="price" placeholder="Price" className="border rounded p-2 w-full" />
            <input type="number" name="duration" placeholder="Months" className="border rounded p-2 w-full" defaultValue={1} />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add</button>
          </form>
        </div>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Members ({members.length})</h2>
            <ul className="text-sm space-y-1">
              {members.map((m) => <li key={m.id}>{m.name} {m.phone && `· ${m.phone}`}</li>)}
            </ul>
          </div>
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Plans ({plans.length})</h2>
            <ul className="text-sm space-y-1">
              {plans.map((p) => <li key={p.id}>{p.name} · ₹{(p.pricePaise/100).toFixed(2)} · {p.durationMonths}mo</li>)}
            </ul>
          </div>
        </div>
      </div>
    </AppShell>
  );
}
