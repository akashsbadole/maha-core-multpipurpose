import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createRecurringTemplate, toggleRecurringTemplate } from "./actions";

export default async function RecurringPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant?.id;

  const parties = await prisma.party.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const templates = await prisma.recurringInvoiceTemplate.findMany({
    where: { tenantId },

    include: { party: true, lines: true },
    orderBy: { createdAt: "desc" },
  });

  return (
    <div className="p-6 max-w-6xl mx-auto">
      <h1 className="text-2xl font-bold mb-4">Recurring Invoices</h1>
      <form action={createRecurringTemplate} className="grid grid-cols-1 md:grid-cols-3 gap-2 mb-6 border p-4 rounded">
        <select name="partyId" className="border rounded p-2" required>
          <option value="">Party</option>
          {parties.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
        </select>
        <select name="frequency" className="border rounded p-2">
          <option value="monthly">Monthly</option>
          <option value="weekly">Weekly</option>
          <option value="quarterly">Quarterly</option>
        </select>
        <input type="number" name="dayOfMonth" placeholder="Day of month" className="border rounded p-2" defaultValue={1} min={1} max={28} />
        <input name="description" placeholder="Description" className="border rounded p-2" required />
        <input type="number" step="0.01" name="rate" placeholder="Rate" className="border rounded p-2" required />
        <input type="number" step="0.01" name="taxPercent" placeholder="GST %" className="border rounded p-2" defaultValue={0} />
        <button className="bg-indigo-600 text-white px-4 py-2 rounded col-span-full">Create Template</button>
      </form>

      <table className="w-full text-sm border">
        <thead className="bg-gray-50">
          <tr>
            <th className="p-2 text-left">Party</th>
            <th className="p-2 text-left">Frequency</th>
            <th className="p-2 text-left">Day</th>
            <th className="p-2 text-left">Amount</th>
            <th className="p-2 text-left">Status</th>
            <th className="p-2 text-left">Action</th>
          </tr>
        </thead>
        <tbody>
          {templates.map((t) => (
            <tr key={t.id} className="border-t">
              <td className="p-2">{t.party.name}</td>
              <td className="p-2">{t.frequency}</td>
              <td className="p-2">{t.dayOfMonth}</td>
              <td className="p-2">₹{((t.lines.reduce((s, l) => s + l.totalPaise, 0)) / 100).toFixed(2)}</td>
              <td className="p-2">{t.isActive ? "Active" : "Paused"}</td>
              <td className="p-2">
                <form action={() => toggleRecurringTemplate(t.id, !t.isActive)}>
                  <button className="text-indigo-600">{t.isActive ? "Pause" : "Resume"}</button>
                </form>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
