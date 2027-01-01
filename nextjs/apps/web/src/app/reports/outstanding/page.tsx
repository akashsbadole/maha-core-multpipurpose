import Link from "next/link";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { formatRupees } from "@/lib/money";

export const dynamic = "force-dynamic";

interface OutstandingRow {
  id: number;
  invoiceNumber: string;
  partyName: string;
  totalPaise: number;
  paidPaise: number;
  balancePaise: number;
  dueDate: Date | null;
}

export default async function OutstandingPage() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return <div className="p-6">No active tenant</div>;

  const invoices = await prisma.invoice.findMany({
    where: { tenantId, status: { not: "cancelled" } },
    include: {
      party: true,
      payments: true,
    },
    orderBy: { issueDate: "asc" },
  });

  const rows: OutstandingRow[] = invoices
    .map((inv) => {
      const paid = inv.payments.reduce((s, p) => s + p.amountPaise, 0);
      const balance = inv.totalPaise - paid;
      return {
        id: inv.id,
        invoiceNumber: inv.invoiceNumber,
        partyName: inv.party?.name || "—",
        totalPaise: inv.totalPaise,
        paidPaise: paid,
        balancePaise: balance,
        dueDate: inv.dueDate,
      };
    })
    .filter((r) => r.balancePaise > 0)
    .sort((a, b) => (a.dueDate?.getTime() ?? 0) - (b.dueDate?.getTime() ?? 0));

  const total = rows.reduce((s, r) => s + r.balancePaise, 0);

  return (
    <div className="p-6 sm:p-8 space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold text-foreground">Outstanding Receivables</h1>
          <p className="text-sm text-foreground/70">Invoices with unpaid balance</p>
        </div>
        <div className="text-sm text-foreground/70">
          Total outstanding: <span className="font-semibold text-indigo-700">{formatRupees(total)}</span>
        </div>
      </div>

      <div className="rounded border border-zinc-200 bg-white shadow-sm">
        <div className="overflow-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-zinc-500">
                <th className="px-4 py-3 text-left">Invoice</th>
                <th className="px-4 py-3 text-left">Party</th>
                <th className="px-4 py-3 text-right">Total</th>
                <th className="px-4 py-3 text-right">Paid</th>
                <th className="px-4 py-3 text-right">Balance</th>
                <th className="px-4 py-3 text-left">Due</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-zinc-100">
              {rows.length === 0 ? (
                <tr><td colSpan={6} className="px-4 py-8 text-center text-zinc-500">No outstanding balances.</td></tr>
              ) : (
                rows.map((r) => (
                  <tr key={r.id} className="hover:bg-zinc-50/50">
                    <td className="px-4 py-3">{r.invoiceNumber}</td>
                    <td className="px-4 py-3">{r.partyName}</td>
                    <td className="px-4 py-3 text-right">{formatRupees(r.totalPaise)}</td>
                    <td className="px-4 py-3 text-right">{formatRupees(r.paidPaise)}</td>
                    <td className="px-4 py-3 text-right font-medium text-indigo-600">{formatRupees(r.balancePaise)}</td>
                    <td className="px-4 py-3">{r.dueDate ? new Date(r.dueDate).toLocaleDateString("en-IN") : "—"}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>

      <Link href="/dashboard" className="text-indigo-600 hover:underline text-sm">Back to dashboard</Link>
    </div>
  );
}
