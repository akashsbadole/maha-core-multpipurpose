import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { formatRupees } from "@/lib/money";

export const dynamic = "force-dynamic";

export default async function SalesReportPage() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return <div className="p-6">No active tenant</div>;

  const invoices = await prisma.invoice.findMany({
    where: { tenantId, documentType: "invoice", status: { not: "cancelled" } },
    orderBy: { issueDate: "desc" },
  });

  const total = invoices.reduce((s, i) => s + i.totalPaise, 0);
  const totalTax = invoices.reduce((s, i) => s + i.taxPaise, 0);

  return (
    <div className="p-6 sm:p-8 space-y-6">
      <h1 className="text-2xl font-semibold text-foreground">Sales Report</h1>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Invoices</div>
          <div className="text-2xl font-semibold">{invoices.length}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Total sales</div>
          <div className="text-2xl font-semibold">{formatRupees(total)}</div>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <div className="text-sm text-zinc-500">Total GST</div>
          <div className="text-2xl font-semibold">{formatRupees(totalTax)}</div>
        </div>
      </div>

      <div className="rounded border border-zinc-200 bg-white shadow-sm">
        <div className="px-4 py-3 border-b border-zinc-200"><h2 className="text-sm font-semibold">Recent invoices</h2></div>
        <div className="overflow-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-zinc-500">
                <th className="px-4 py-3 text-left">Invoice</th>
                <th className="px-4 py-3 text-left">Date</th>
                <th className="px-4 py-3 text-right">Subtotal</th>
                <th className="px-4 py-3 text-right">Tax</th>
                <th className="px-4 py-3 text-right">Total</th>
                <th className="px-4 py-3 text-left">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-zinc-100">
              {invoices.map((i) => (
                <tr key={i.id} className="hover:bg-zinc-50/50">
                  <td className="px-4 py-3 font-medium">{i.invoiceNumber}</td>
                  <td className="px-4 py-3">{new Date(i.issueDate).toLocaleDateString("en-IN")}</td>
                  <td className="px-4 py-3 text-right">{formatRupees(i.subtotalPaise)}</td>
                  <td className="px-4 py-3 text-right">{formatRupees(i.taxPaise)}</td>
                  <td className="px-4 py-3 text-right font-medium">{formatRupees(i.totalPaise)}</td>
                  <td className="px-4 py-3">{i.status}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
