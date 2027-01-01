import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { formatRupees } from "@/lib/money";

export const dynamic = "force-dynamic";

export default async function SummaryPage() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return <div className="p-6">No active tenant</div>;

  const [invoiceCount, invoiceSum, paymentSum, partyCount, itemCount] = await Promise.all([
    prisma.invoice.count({ where: { tenantId } }),
    prisma.invoice.aggregate({ _sum: { totalPaise: true }, where: { tenantId } }),
    prisma.payment.aggregate({ _sum: { amountPaise: true }, where: { tenantId } }),
    prisma.party.count({ where: { tenantId } }),
    prisma.item.count({ where: { tenantId } }),
  ]);

  return (
    <div className="p-6 sm:p-8 space-y-6">
      <h1 className="text-2xl font-semibold text-foreground">Summary</h1>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Invoices</div>
          <div className="text-2xl font-semibold">{invoiceCount}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Total invoiced</div>
          <div className="text-2xl font-semibold">{formatRupees(invoiceSum._sum.totalPaise ?? 0)}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Total collected</div>
          <div className="text-2xl font-semibold">{formatRupees(paymentSum._sum.amountPaise ?? 0)}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Parties</div>
          <div className="text-2xl font-semibold">{partyCount}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Items</div>
          <div className="text-2xl font-semibold">{itemCount}</div>
        </div>
      </div>

      <div className="rounded border border-zinc-200 bg-white shadow-sm p-4">
        <div className="flex flex-wrap gap-4 text-sm">
          <a href="/reports/outstanding" className="text-indigo-600 hover:underline">Outstanding</a>
          <a href="/reports/sales" className="text-indigo-600 hover:underline">Sales</a>
          <a href="/reports/party-ledger" className="text-indigo-600 hover:underline">Party Ledger</a>
        </div>
      </div>
    </div>
  );
}
