import Link from "next/link";
import { getSession } from "@/lib/auth";
import { redirect } from "next/navigation";

export const dynamic = "force-dynamic";

export default async function Home() {
  const session = await getSession();
  if (session) redirect("/dashboard");

  return (
    <div className="min-h-screen bg-gradient-to-b from-zinc-50 to-white">
      <header className="border-b border-zinc-200 bg-white/80 backdrop-blur">
        <div className="mx-auto max-w-6xl px-6 py-4 flex items-center justify-between">
          <span className="text-lg font-semibold text-foreground">MahaCore</span>
          <nav className="flex items-center gap-4 text-sm">
            <Link href="/login" className="text-zinc-600 hover:text-foreground">Login</Link>
            <Link href="/register" className="rounded bg-indigo-600 px-4 py-2 text-white font-semibold hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              Start free trial
            </Link>
          </nav>
        </div>
      </header>

      <main className="mx-auto max-w-6xl px-6 py-16 sm:py-24">
        <div className="text-center space-y-6">
          <span className="inline-flex items-center rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-600">
            Built for Indian SMEs · GST-ready
          </span>
          <h1 className="text-4xl sm:text-5xl font-bold tracking-tight text-foreground">
            Billing, inventory and operations for{" "}
            <span className="text-indigo-600">your business</span>
          </h1>
          <p className="mx-auto max-w-2xl text-lg text-zinc-600">
            Invoices, payments, reminders, party ledger and 16+ business modules — retail, society, pharmacy, clinic, coaching, gym, events, tailor, salon, agri, dairy, transport, builder, photographer, broker and driving school.
          </p>
          <div className="flex flex-col sm:flex-row items-center justify-center gap-4">
            <Link href="/register" className="rounded bg-indigo-600 px-6 py-3 text-base font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              Start free trial
            </Link>
            <Link href="/free-invoice-generator" className="rounded border border-zinc-300 bg-white px-6 py-3 text-base font-semibold text-zinc-700 hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
              Free invoice generator
            </Link>
            <Link href="/login" className="text-base font-medium text-zinc-600 hover:text-foreground">
              Sign in →
            </Link>
          </div>
        </div>

        <div className="mt-20 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {[
            { title: "GST invoices", body: "Tax-inclusive or exclusive, CGST/SGST/IGST, HSN/SAC, place of supply, themes." },
            { title: "Payments & ledger", body: "Allocate payments, track advances, refunds, outstanding and party ledger." },
            { title: "WhatsApp & PDF", body: "Share signed invoice links, download PDFs, send reminders via WhatsApp." },
            { title: "16 verticals", body: "Pharmacy FEFO, clinic tokens, dairy rate charts, gym memberships and more." },
          ].map((f) => (
            <div key={f.title} className="rounded border border-zinc-200 bg-white p-6 shadow-sm">
              <h3 className="text-base font-semibold text-foreground">{f.title}</h3>
              <p className="mt-2 text-sm text-zinc-600">{f.body}</p>
            </div>
          ))}
        </div>

        <div className="mt-16 text-center">
          <p className="text-sm text-zinc-500">
            Free calculators: EMI, GST, SIP, PPF, FD, RD, NPS, HRA, salary, income tax, retirement and more.
          </p>
          <div className="mt-4 flex flex-wrap justify-center gap-2">
            {["/calculators/emi", "/calculators/gst", "/calculators/sip", "/calculators/ppf", "/calculators/fd", "/calculators/retirement"].map((href) => (
              <Link key={href} href={href} className="text-sm text-indigo-600 hover:underline">
                {href.split("/").pop()?.toUpperCase()}
              </Link>
            ))}
          </div>
        </div>
      </main>

      <footer className="border-t border-zinc-200 bg-white">
        <div className="mx-auto max-w-6xl px-6 py-8 text-sm text-zinc-500 flex flex-col sm:flex-row items-center justify-between gap-4">
          <span>© {new Date().getFullYear()} MahaCore. All rights reserved.</span>
          <div className="flex gap-4">
            <Link href="/login" className="hover:text-foreground">Login</Link>
            <Link href="/register" className="hover:text-foreground">Register</Link>
            <Link href="/free-invoice-generator" className="hover:text-foreground">Free invoice generator</Link>
          </div>
        </div>
      </footer>
    </div>
  );
}
