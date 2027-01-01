"use client";

import { useActionState, useState, useEffect } from "react";
import Link from "next/link";
import { createCreditNote } from "./actions";
import { AppShell } from "@/components/app-shell";
import { formatRupees } from "@/lib/money";

type FormState = {
  ok?: boolean;
  error?: string;
  fieldErrors?: Record<string, string[] | undefined>;
};

const initialState: FormState = { error: undefined, fieldErrors: undefined };

type Line = {
  description: string;
  quantity: number;
  ratePaise: number;
  taxRatePercent: number;
};

export default function CreditNotesPage() {
  const [state, formAction, isPending] = useActionState(
    async (_prevState: FormState | null, formData: FormData) => createCreditNote(formData),
    initialState,
  );
  const [creditNotes, setCreditNotes] = useState<Array<{ id: number; invoiceNumber: string; party: { name: string } | null; issueDate: string; totalPaise: number }>>([]);
  const [loading, setLoading] = useState(true);
  const [partyId, setPartyId] = useState("");
  const [originalInvoiceNumber, setOriginalInvoiceNumber] = useState("");
  const [issueDate, setIssueDate] = useState(new Date().toISOString().slice(0, 16));
  const [notes, setNotes] = useState("");
  const [lines, setLines] = useState<Line[]>([{ description: "", quantity: 1, ratePaise: 0, taxRatePercent: 0 }]);

  const load = async () => {
    try {
      const res = await fetch("/api/credit-notes");
      const data = await res.json();
      setCreditNotes(data);
    } catch {
      // ignored
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    load();
  }, []);

  const totals = lines.reduce((s, l) => s + l.quantity * l.ratePaise, 0);

  function addLine() {
    setLines([...lines, { description: "", quantity: 1, ratePaise: 0, taxRatePercent: 0 }]);
  }
  function removeLine(index: number) {
    if (lines.length === 1) return;
    setLines(lines.filter((_, i) => i !== index));
  }
  function updateLine(index: number, field: keyof Line, value: string | number) {
    const next = [...lines];
    next[index] = { ...next[index], [field]: value };
    setLines(next);
  }

  function handleSubmit(event: React.FormEvent) {
    event.preventDefault();
    const formData = new FormData();
    formData.append("partyId", partyId);
    formData.append("originalInvoiceNumber", originalInvoiceNumber);
    formData.append("issueDate", issueDate);
    formData.append("notes", notes);
    lines.forEach((l) => formData.append("lines", JSON.stringify(l)));
    formAction(formData);
  }

  return (
    <AppShell>
      <div className="max-w-4xl">
        <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
          <div>
            <h1 className="text-2xl font-semibold text-foreground">Credit Notes</h1>
            <p className="text-sm text-foreground/70">Credit notes against original invoices</p>
          </div>
          <Link
            href="/credit-notes/new"
            className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            Create credit note
          </Link>
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Credit note list</h2>
            {loading ? (
              <span className="text-xs text-zinc-500">Loading...</span>
            ) : (
              <span className="text-xs text-zinc-500">{creditNotes.length} credit notes</span>
            )}
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Credit Note</th>
                  <th className="px-4 py-3 text-left">Customer</th>
                  <th className="px-4 py-3 text-left">Date</th>
                  <th className="px-4 py-3 text-right">Amount</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || creditNotes.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No credit notes yet."}
                    </td>
                  </tr>
                ) : (
                  creditNotes.map((cn) => (
                    <tr key={cn.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3 font-medium">{cn.invoiceNumber}</td>
                      <td className="px-4 py-3">{cn.party?.name || "—"}</td>
                      <td className="px-4 py-3">{new Date(cn.issueDate).toLocaleDateString("en-IN")}</td>
                      <td className="px-4 py-3 text-right font-medium">{formatRupees(cn.totalPaise)}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Create credit note</h2>
          {state?.error && (
            <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{state.error}</div>
          )}
          {state?.fieldErrors && (
            <ul className="text-sm text-indigo-600 list-disc list-inside space-y-1">
              {Object.entries(state.fieldErrors).map(([field, messages]) => (
                <li key={field}>
                  {field}: {Array.isArray(messages) ? messages.join(", ") : messages}
                </li>
              ))}
            </ul>
          )}
          <form onSubmit={handleSubmit} className="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div className="col-span-4 sm:col-span-2">
              <label className="block text-sm font-medium text-foreground mb-1">Customer</label>
              <input
                name="partyId"
                value={partyId}
                onChange={(e) => setPartyId(e.target.value)}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                placeholder="Customer ID"
              />
            </div>
            <div className="col-span-4 sm:col-span-2">
              <label className="block text-sm font-medium text-foreground mb-1">Reference original invoice</label>
              <input
                name="originalInvoiceNumber"
                value={originalInvoiceNumber}
                onChange={(e) => setOriginalInvoiceNumber(e.target.value)}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Issue date</label>
              <input
                name="issueDate"
                type="datetime-local"
                value={issueDate}
                onChange={(e) => setIssueDate(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div className="col-span-4 sm:col-span-4">
              <label className="block text-sm font-medium text-foreground mb-1">Notes</label>
              <textarea
                name="notes"
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                rows={2}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div className="border-t pt-4">
              <h3 className="text-sm font-semibold text-foreground mb-3">Credit lines</h3>
              <div className="space-y-3">
                {lines.map((line, index) => (
                  <div key={index} className="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end border border-zinc-200 rounded p-3">
                    <div>
                      <label className="text-xs font-medium text-zinc-500 block mb-1">Description</label>
                      <input
                        value={line.description}
                        onChange={(e) => updateLine(index, "description", e.target.value)}
                        className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                      />
                    </div>
                    <div>
                      <label className="text-xs font-medium text-zinc-500 block mb-1">Qty</label>
                      <input
                        type="number"
                        min="1"
                        value={line.quantity}
                        onChange={(e) => updateLine(index, "quantity", Number(e.target.value) || 1)}
                        className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                      />
                    </div>
                    <div>
                      <label className="text-xs font-medium text-zinc-500 block mb-1">Rate (₹)</label>
                      <input
                        type="number"
                        min="0"
                        step="0.01"
                        value={line.ratePaise / 100}
                        onChange={(e) => updateLine(index, "ratePaise", Math.round((Number(e.target.value) || 0) * 100))}
                        className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                      />
                    </div>
                    <div>
                      <label className="text-xs font-medium text-zinc-500 block mb-1">Tax %</label>
                      <input
                        type="number"
                        min="0"
                        max="100"
                        step="0.25"
                        value={line.taxRatePercent}
                        onChange={(e) => updateLine(index, "taxRatePercent", Number(e.target.value) || 0)}
                        className="w-full rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                      />
                    </div>
                    <button
                      type="button"
                      onClick={() => removeLine(index)}
                      disabled={lines.length === 1}
                      className="rounded border border-zinc-300 bg-background px-2 py-1.5 text-sm text-zinc-500 disabled:opacity-50 hover:bg-zinc-100 focus:outline-none"
                    >
                      Remove
                    </button>
                  </div>
                ))}
                <button
                  type="button"
                  onClick={addLine}
                  className="rounded border border-zinc-300 bg-background px-3 py-1.5 text-sm text-zinc-600 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  Add line
                </button>
              </div>
            </div>
            <div className="col-span-4 sm:col-span-4 pt-2">
              <div className="flex justify-end">
                <p className="font-semibold text-right">{formatRupees(totals)}</p>
              </div>
            </div>
            <button
              type="submit"
              disabled={isPending || !partyId || !originalInvoiceNumber}
              className="col-span-4 sm:col-span-2 rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              {isPending ? "Creating..." : "Create credit note"}
            </button>
          </form>
        </div>
      </div>
    </AppShell>
  );
}
