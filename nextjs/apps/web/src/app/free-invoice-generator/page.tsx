"use client";

import { useState } from "react";
import Link from "next/link";
import { formatRupees, computeInvoiceTotals } from "@/lib/money";

type Line = { description: string; quantity: number; ratePaise: number; taxRatePercent: number };

export default function FreeInvoiceGeneratorPage() {
  const [partyName, setPartyName] = useState("");
  const [partyPhone, setPartyPhone] = useState("");
  const [businessName, setBusinessName] = useState("My Business");
  const [issueDate, setIssueDate] = useState(new Date().toISOString().slice(0, 10));
  const [notes, setNotes] = useState("");
  const [lines, setLines] = useState<Line[]>([{ description: "", quantity: 1, ratePaise: 0, taxRatePercent: 0 }]);
  const [pdfUrl, setPdfUrl] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const totals = computeInvoiceTotals(lines);

  function addLine() { setLines([...lines, { description: "", quantity: 1, ratePaise: 0, taxRatePercent: 0 }]); }
  function removeLine(i: number) { if (lines.length === 1) return; setLines(lines.filter((_, idx) => idx !== i)); }
  function updateLine(i: number, field: keyof Line, value: string | number) {
    const next = [...lines]; next[i] = { ...next[i], [field]: value }; setLines(next);
  }

  async function generatePdf() {
    setLoading(true);
    setError(null);
    try {
      const res = await fetch("/api/free-invoice-pdf", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ businessName, partyName, partyPhone, issueDate, notes, lines }),
      });
      if (!res.ok) throw new Error("PDF generation failed");
      const blob = await res.blob();
      const url = URL.createObjectURL(blob);
      setPdfUrl(url);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Unknown error");
    } finally {
      setLoading(false);
    }
  }

  function shareWhatsApp() {
    const text = `Invoice from ${businessName} to ${partyName} - Total: ${formatRupees(totals.totalPaise)}. ${pdfUrl ? pdfUrl : ""}`;
    window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, "_blank");
  }

  return (
    <div className="min-h-screen bg-zinc-50">
      <header className="border-b border-zinc-200 bg-white/80 backdrop-blur">
        <div className="mx-auto max-w-6xl px-6 py-4 flex items-center justify-between">
          <Link href="/" className="text-lg font-semibold text-foreground">MahaCore</Link>
          <nav className="flex items-center gap-4 text-sm">
            <Link href="/login" className="text-zinc-600 hover:text-foreground">Login</Link>
            <Link href="/register" className="rounded bg-indigo-600 px-4 py-2 text-white font-semibold hover:bg-indigo-700">Start free trial</Link>
          </nav>
        </div>
      </header>

      <main className="mx-auto max-w-4xl px-6 py-10">
        <h1 className="text-2xl font-bold text-foreground mb-2">Free Invoice Generator</h1>
        <p className="text-sm text-zinc-600 mb-6">
          Create a GST invoice without signing up. No data is stored — everything stays in your browser until you download the PDF.
        </p>

        <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Your business name</label>
              <input value={businessName} onChange={(e) => setBusinessName(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Customer name</label>
              <input value={partyName} onChange={(e) => setPartyName(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Customer phone</label>
              <input value={partyPhone} onChange={(e) => setPartyPhone(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Issue date</label>
              <input type="date" value={issueDate} onChange={(e) => setIssueDate(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            </div>
          </div>

          <div className="border-t pt-4">
            <h3 className="text-sm font-semibold text-foreground mb-3">Line items</h3>
            <div className="space-y-3">
              {lines.map((line, index) => (
                <div key={index} className="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end border border-zinc-200 rounded p-3">
                  <div>
                    <label className="text-xs font-medium text-zinc-500 block mb-1">Description</label>
                    <input value={line.description} onChange={(e) => updateLine(index, "description", e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                  </div>
                  <div>
                    <label className="text-xs font-medium text-zinc-500 block mb-1">Qty</label>
                    <input type="number" min="1" value={line.quantity} onChange={(e) => updateLine(index, "quantity", Number(e.target.value) || 1)} className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                  </div>
                  <div>
                    <label className="text-xs font-medium text-zinc-500 block mb-1">Rate (₹)</label>
                    <input type="number" min="0" step="0.01" value={line.ratePaise / 100} onChange={(e) => updateLine(index, "ratePaise", Math.round((Number(e.target.value) || 0) * 100))} className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                  </div>
                  <div>
                    <label className="text-xs font-medium text-zinc-500 block mb-1">Tax %</label>
                    <input type="number" min="0" max="100" step="0.25" value={line.taxRatePercent} onChange={(e) => updateLine(index, "taxRatePercent", Number(e.target.value) || 0)} className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                  </div>
                  <button type="button" onClick={() => removeLine(index)} disabled={lines.length === 1} className="rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm text-zinc-500 disabled:opacity-50 hover:bg-zinc-100 focus:outline-none">
                    Remove
                  </button>
                </div>
              ))}
              <button type="button" onClick={addLine} className="rounded border border-zinc-300 bg-background px-3 py-1.5 text-sm text-zinc-600 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                Add line
              </button>
            </div>
          </div>

          <div className="flex justify-between pt-4 border-t">
            <div><p className="text-sm text-zinc-600">Subtotal</p><p className="font-semibold">{formatRupees(totals.subtotalPaise)}</p></div>
            <div><p className="text-sm text-zinc-600">Tax</p><p className="font-semibold">{formatRupees(totals.taxPaise)}</p></div>
            <div><p className="text-sm text-zinc-600">Total</p><p className="font-semibold text-foreground">{formatRupees(totals.totalPaise)}</p></div>
          </div>

          <div className="col-span-4">
            <label className="block text-sm font-medium text-foreground mb-1">Notes</label>
            <textarea value={notes} onChange={(e) => setNotes(e.target.value)} rows={2} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>

          {error && <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{error}</div>}

          <div className="flex flex-wrap gap-3">
            <button
              type="button"
              onClick={generatePdf}
              disabled={loading || !businessName || !partyName}
              className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              {loading ? "Generating..." : "Generate PDF"}
            </button>
            {pdfUrl && (
              <>
                <a href={pdfUrl} download="invoice.pdf" className="rounded border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  Download PDF
                </a>
                <button type="button" onClick={shareWhatsApp} className="rounded border border-green-600 bg-green-50 px-4 py-2 text-sm font-semibold text-green-700 hover:bg-green-100 focus:outline-none focus:ring-2 focus:ring-green-500">
                  Share via WhatsApp
                </button>
              </>
            )}
          </div>

          {pdfUrl && (
            <div className="border-t pt-4">
              <iframe src={pdfUrl} className="w-full h-[400px] border border-zinc-200 rounded" title="Invoice preview" />
            </div>
          )}
        </div>

        <p className="text-xs text-zinc-500 text-center mt-6">
          Free tool. No data stored. For full features (recurring invoices, reminders, payments, ledger, 16 business modules),{" "}
          <Link href="/register" className="text-indigo-600 hover:underline">create an account</Link>.
        </p>
      </main>
    </div>
  );
}
