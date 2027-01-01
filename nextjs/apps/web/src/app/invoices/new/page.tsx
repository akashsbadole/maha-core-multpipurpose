import Link from "next/link";
import { requireSession } from "@/lib/auth";
import { prisma } from "@/lib/prisma";
import InvoiceForm from "@/app/invoices/new/form";

export const dynamic = "force-dynamic";

export default async function NewInvoicePage() {
  const session = await requireSession();
  const tenantId = session.tenant?.id;
  if (!tenantId) return <div className="p-6">No active tenant</div>;

  const parties = await prisma.party.findMany({
    where: { tenantId },
    orderBy: { name: "asc" },
    take: 100,
  });

  return (
    <div className="p-6 sm:p-8 space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold text-foreground">Create invoice</h1>
          <p className="text-sm text-foreground/70">GST invoice, line items, totals and PDF</p>
        </div>
        <Link
          href="/invoices"
          className="rounded border border-zinc-300 bg-white px-4 py-2 text-sm text-zinc-600 shadow-sm hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
          Back to invoices
        </Link>
      </div>

      <InvoiceForm parties={parties} />
    </div>
  );
}
