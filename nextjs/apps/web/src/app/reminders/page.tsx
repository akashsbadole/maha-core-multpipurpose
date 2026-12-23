import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";

export default async function RemindersPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant?.id;

  const reminders = await prisma.reminder.findMany({
    where: { tenantId },

    include: { party: true, invoice: true },
    orderBy: { scheduledAt: "desc" },
  });

  return (
    <div className="p-6 max-w-6xl mx-auto">
      <h1 className="text-2xl font-bold mb-4">Reminders</h1>
      <table className="w-full text-sm border">
        <thead className="bg-gray-50">
          <tr>
            <th className="p-2 text-left">Scheduled</th>
            <th className="p-2 text-left">Channel</th>
            <th className="p-2 text-left">Party</th>
            <th className="p-2 text-left">Invoice</th>
            <th className="p-2 text-left">Subject</th>
            <th className="p-2 text-left">Status</th>
          </tr>
        </thead>
        <tbody>
          {reminders.map((r) => (
            <tr key={r.id} className="border-t">
              <td className="p-2">{r.scheduledAt.toLocaleString()}</td>
              <td className="p-2">{r.channel}</td>
              <td className="p-2">{r.party?.name ?? "—"}</td>
              <td className="p-2">{r.invoice?.invoiceNumber ?? "—"}</td>
              <td className="p-2">{r.subject}</td>
              <td className="p-2">{r.status}</td>
            </tr>
          ))}
          {reminders.length === 0 && <tr><td colSpan={6} className="p-4 text-center text-gray-500">No reminders scheduled.</td></tr>}
        </tbody>
      </table>
    </div>
  );
}
