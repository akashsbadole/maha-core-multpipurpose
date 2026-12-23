import Link from "next/link";
import { requireSession } from "@/lib/auth";
import { logout } from "@/app/logout/action";
import { prisma } from "@/lib/prisma";
import { formatRupees } from "@/lib/money";

export const dynamic = "force-dynamic";

export default async function DashboardPage() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) {
    return <div className="p-6">No active tenant</div>;
  }

  const [tenant, recentInvoices] = await Promise.all([
    prisma.tenant.findUnique({ where: { id: tenantId } }),
    prisma.invoice.findMany({
      where: { tenantId },
      orderBy: { createdAt: "desc" },
      take: 8,
      include: { party: true, items: true, payments: true },
    }),
  ]);

  return (
    <div className="p-6 sm:p-8 space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold text-foreground">Dashboard</h1>
          <p className="text-sm text-foreground/70">{tenant?.name} · {tenant?.businessType}</p>
        </div>
        <form action={logout} className="flex items-end gap-2">
          <button
            type="submit"
            className="rounded border border-zinc-300 bg-white px-3 py-2 text-sm text-foreground shadow-sm hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            Sign out
          </button>
        </form>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Total invoices</p>
          <p className="mt-1 text-2xl font-semibold text-foreground">{recentInvoices.length}</p>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Total billed</p>
          <p className="mt-1 text-2xl font-semibold text-foreground">{formatRupees(recentInvoices.reduce((s, i) => s + i.totalPaise, 0))}</p>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Plan</p>
          <p className="mt-1 text-2xl font-semibold text-foreground">{tenant?.plan}</p>
        </div>
      </div>

      <div className="rounded border border-zinc-200 bg-white shadow-sm">
        <div className="border-b border-zinc-200 px-4 py-3">
          <h2 className="text-sm font-semibold text-foreground">Recent invoices</h2>
        </div>
        <div className="overflow-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-zinc-500">
                <th className="px-4 py-3 text-left">Invoice</th>
                <th className="px-4 py-3 text-left">Customer</th>
                <th className="px-4 py-3 text-left">Date</th>
                <th className="px-4 py-3 text-right">Total</th>
                <th className="px-4 py-3 text-left">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-zinc-100">
              {recentInvoices.map((inv) => (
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
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="border-t border-zinc-200 px-4 py-3 text-right">
          <Link
            href="/invoices/new"
            className="text-sm font-medium text-blue-600 hover:text-blue-700 focus:outline-none focus:underline"
          >
            Create invoice →
          </Link>
        </div>
      </div>
    </div>
  );
}