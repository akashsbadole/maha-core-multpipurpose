import { AppShell } from "@/components/app-shell";
import Link from "next/link";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { formatRupees } from "@/lib/money";

export const dynamic = "force-dynamic";

export default async function InvoicesPage() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return <div className="p-6">No active tenant</div>;

  const invoices = await prisma.invoice.findMany({
    where: { tenantId },
    orderBy: { createdAt: "desc" },
    include: { party: true, _count: { select: { items: true, payments: true } } },
  });

  return (
    <AppShell>
      <div className="p-6 sm:p-8 space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold text-foreground">Invoices</h1>
          <p className="text-sm text-foreground/70">Customers · GST invoices · payments · ledger</p>
        </div>
        <Link href="/invoices/new" className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
          Create invoice
        </Link>
      </div>

      <div className="rounded border border-zinc-200 bg-white shadow-sm">
        <div className="overflow-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-zinc-500">
                <th className="px-4 py-3 text-left">Invoice</th>
                <th className="px-4 py-3 text-left">Customer</th>
                <th className="px-4 py-3 text-left">Date</th>
                <th className="px-4 py-3 text-right">Total</th>
                <th className="px-4 py-3 text-left">Status</th>
                <th className="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-zinc-100">
              {invoices.map((inv) => (
                <tr key={inv.id} className="hover:bg-zinc-50/50">
                  <td className="px-4 py-3 font-medium">{inv.invoiceNumber}</td>
                  <td className="px-4 py-3">{inv.party?.name || "—"}</td>
                  <td className="px-4 py-3">{new Date(inv.issueDate).toLocaleDateString("en-IN")}</td>
                  <td className="px-4 py-3 text-right font-medium">{formatRupees(inv.totalPaise)}</td>
                  <td className="px-4 py-3">
                    <span className="inline-flex items-center rounded-full border border-zinc-200 px-2 py-1 text-xs font-semibold text-zinc-600">
                      {inv.status}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-right">
                    <Link href={`/invoices/${inv.invoiceNumber}`} className="text-indigo-600 text-sm hover:underline">
                      View
                    </Link>
                    {" · "}
                    <a
                      href={`/invoices/${inv.invoiceNumber}/pdf`}
                      className="text-zinc-600 text-sm hover:underline"
                      target="_blank"
                      rel="noopener noreferrer"
                    >
                      PDF
                    </a>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
      </div>
    </AppShell>
  );
}
