import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { formatRupees } from "@/lib/money";

export const dynamic = "force-dynamic";

export default async function PartyLedgerPage() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return <div className="p-6">No active tenant</div>;

  const parties = await prisma.party.findMany({
    where: { tenantId },
    include: {
      invoices: { include: { payments: true } },
    },
  });

  const rows = parties.map((p) => {
    const total = p.invoices.reduce((s, i) => s + i.totalPaise, 0);
    const paid = p.invoices.reduce((s, i) => s + i.payments.reduce((ss, pm) => ss + pm.amountPaise, 0), 0);
    return {
      id: p.id,
      name: p.name,
      phone: p.phone,
      totalPaise: total,
      paidPaise: paid,
      balancePaise: total - paid,
    };
  });

  const grandTotal = rows.reduce((s, r) => s + r.totalPaise, 0);
  const grandPaid = rows.reduce((s, r) => s + r.paidPaise, 0);
  const grandBalance = rows.reduce((s, r) => s + r.balancePaise, 0);

  return (
    <div className="p-6 sm:p-8 space-y-6">
      <h1 className="text-2xl font-semibold text-foreground">Party Ledger</h1>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Total billed</div>
          <div className="text-2xl font-semibold">{formatRupees(grandTotal)}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Total paid</div>
          <div className="text-2xl font-semibold">{formatRupees(grandPaid)}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Outstanding</div>
          <div className="text-2xl font-semibold text-indigo-700">{formatRupees(grandBalance)}</div>
        </div>
      </div>

      <div className="rounded border border-zinc-200 bg-white shadow-sm">
        <div className="overflow-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-zinc-500">
                <th className="px-4 py-3 text-left">Party</th>
                <th className="px-4 py-3 text-left">Phone</th>
                <th className="px-4 py-3 text-right">Total billed</th>
                <th className="px-4 py-3 text-right">Paid</th>
                <th className="px-4 py-3 text-right">Balance</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-zinc-100">
              {rows.length === 0 ? (
                <tr><td colSpan={5} className="px-4 py-8 text-center text-zinc-500">No parties.</td></tr>
              ) : (
                rows.map((r) => (
                  <tr key={r.id} className="hover:bg-zinc-50/50">
                    <td className="px-4 py-3 font-medium">{r.name}</td>
                    <td className="px-4 py-3">{r.phone || "—"}</td>
                    <td className="px-4 py-3 text-right">{formatRupees(r.totalPaise)}</td>
                    <td className="px-4 py-3 text-right">{formatRupees(r.paidPaise)}</td>
                    <td className="px-4 py-3 text-right font-medium text-indigo-600">{formatRupees(r.balancePaise)}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
