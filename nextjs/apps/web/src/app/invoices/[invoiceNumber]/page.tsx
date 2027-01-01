import Link from "next/link";
import { notFound } from "next/navigation";
import { requireSession, signShareToken } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import { formatRupees } from "@/lib/money";
import { AppShell } from "@/components/app-shell";
import { voidInvoice, convertToInvoice } from "@/app/invoices/actions";

export const dynamic = "force-dynamic";

export default async function InvoicePage({ params }: { params: Promise<{ invoiceNumber: string }> }) {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return <div className="p-6">No active tenant</div>;

  const { invoiceNumber } = await params;
  const invoice = await prisma.invoice.findFirst({
    where: { invoiceNumber, tenantId },
    include: { party: true, items: true, payments: true },
  });

  if (!invoice) notFound();

  const paid = invoice.payments.reduce((sum, p) => sum + p.amountPaise, 0);
  const shareToken = signShareToken(invoice.id, 1_000_000_000_000_000);
  const shareUrl = `${process.env.APP_URL || "http://localhost:3000"}/share/invoice/${invoice.id}?token=${encodeURIComponent(shareToken)}`;

  return (
    <AppShell>
      <div className="p-6 sm:p-8 space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold text-foreground">{invoice.invoiceNumber}</h1>
          <p className="text-sm text-foreground/70">
            {new Date(invoice.issueDate).toLocaleDateString("en-IN")} · {invoice.documentType} · {invoice.status}
          </p>
        </div>
        <div className="flex gap-2">
          <a
            href={`/invoices/${invoice.invoiceNumber}/pdf`}
            target="_blank"
            rel="noopener noreferrer"
            className="rounded border border-zinc-300 bg-white px-4 py-2 text-sm text-zinc-600 shadow-sm hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            Download PDF
          </a>
          <a
            href={shareUrl}
            className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            Share link (7 days)
          </a>
          <Link
            href="/invoices"
            className="rounded border border-zinc-300 bg-white px-4 py-2 text-sm text-zinc-600 shadow-sm hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            Back
          </Link>
          {invoice.status !== "cancelled" && (
            <form action={voidInvoice} className="inline">
              <input type="hidden" name="invoiceNumber" value={invoice.invoiceNumber} />
              <button type="submit" className="rounded border border-indigo-300 bg-indigo-50 px-4 py-2 text-sm text-indigo-700 shadow-sm hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                Void
              </button>
            </form>
          )}
          {invoice.documentType !== "invoice" && (
            <form action={convertToInvoice} className="inline">
              <input type="hidden" name="invoiceNumber" value={invoice.invoiceNumber} />
              <button type="submit" className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                Convert to invoice
              </button>
            </form>
          )}
        </div>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Customer</p>
          <p className="mt-1 font-medium">{invoice.party?.name || "—"}</p>
          <p className="text-sm text-zinc-500">{invoice.party?.phone || "—"}</p>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Total</p>
          <p className="mt-1 text-2xl font-semibold text-foreground">{formatRupees(invoice.totalPaise)}</p>
          <p className="text-sm text-zinc-500">Paid {formatRupees(paid)} · Due {formatRupees(invoice.totalPaise - paid)}</p>
        </div>
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Financial year</p>
          <p className="mt-1 font-semibold">{invoice.financialYear}</p>
          <p className="text-sm text-zinc-500">Sequence {invoice.sequenceNumber}</p>
        </div>
      </div>

      <div className="rounded border border-zinc-200 bg-white shadow-sm">
        <div className="border-b border-zinc-200 px-4 py-3">
          <h2 className="text-sm font-semibold text-foreground">Line items</h2>
        </div>
        <table className="w-full text-sm">
          <thead>
            <tr className="text-zinc-500">
              <th className="px-4 py-3 text-left">Description</th>
              <th className="px-4 py-3 text-right">Qty</th>
              <th className="px-4 py-3 text-right">Rate</th>
              <th className="px-4 py-3 text-right">Tax %</th>
              <th className="px-4 py-3 text-right">Total</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-zinc-100">
            {invoice.items.map((item) => (
              <tr key={item.id} className="hover:bg-zinc-50/50">
                <td className="px-4 py-3">{item.description}</td>
                <td className="px-4 py-3 text-right">{item.quantity}</td>
                <td className="px-4 py-3 text-right">{formatRupees(item.ratePaise)}</td>
                <td className="px-4 py-3 text-right">{(item.taxRateBps / 100).toFixed(2)}%</td>
                <td className="px-4 py-3 text-right font-medium">{formatRupees(item.totalPaise)}</td>
              </tr>
            ))}
          </tbody>
        </table>
        <div className="border-t border-zinc-200 p-4 text-right">
          <p className="text-sm font-semibold">{formatRupees(invoice.totalPaise)}</p>
        </div>
      </div>

      {invoice.notes && (
        <div className="rounded border border-zinc-200 bg-white p-4 shadow-sm">
          <h2 className="text-sm font-semibold text-foreground mb-2">Notes</h2>
          <p className="text-zinc-600 whitespace-pre-line">{invoice.notes}</p>
        </div>
      )}
    </div>
    </AppShell>
  );
}


