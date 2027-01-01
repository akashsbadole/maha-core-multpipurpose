"use client";

import { useActionState, useState, useEffect } from "react";
import { createInvoice } from "../actions";
import { formatRupees, computeInvoiceTotals } from "@/lib/money";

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

const today = new Date().toISOString().slice(0, 16);
const dueDefault = new Date(Date.now() + 15 * 24 * 60 * 60 * 1000).toISOString().slice(0, 16);

export default function InvoiceForm({ parties }: { parties: Array<{ id: number; name: string }> }) {
  const [state, formAction, isPending] = useActionState(
    async (_prevState: FormState | null, formData: FormData) => createInvoice(formData),
    initialState,
  );
  const [partyId, setPartyId] = useState("");
  const [issueDate, setIssueDate] = useState(today);
  const [dueDate, setDueDate] = useState(dueDefault);
  const [notes, setNotes] = useState("");
  const [isTaxInclusive, setIsTaxInclusive] = useState(false);
  const [lines, setLines] = useState<Line[]>([
    { description: "", quantity: 1, ratePaise: 0, taxRatePercent: 0 },
  ]);

  const totals = computeInvoiceTotals(lines);

  useEffect(() => {
    if (state?.ok) return;
  }, [state]);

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
    formData.append("documentType", "invoice");
    formData.append("issueDate", issueDate);
    formData.append("dueDate", dueDate);
    formData.append("notes", notes);
    formData.append("isTaxInclusive", String(isTaxInclusive));
    lines.forEach((line) => formData.append("lines", JSON.stringify(line)));
    formAction(formData);
  }

  return (
    <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-6">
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
      <form onSubmit={handleSubmit} className="space-y-5">
        <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
          <div className="col-span-4 sm:col-span-2">
            <label className="block text-sm font-medium text-foreground mb-1">Customer</label>
            <select
              name="partyId"
              value={partyId}
              onChange={(e) => setPartyId(e.target.value)}
              className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="">Select customer</option>
              {parties.map((p) => (
                <option key={p.id} value={String(p.id)}>
                  {p.name}
                </option>
              ))}
            </select>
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
          <div>
            <label className="block text-sm font-medium text-foreground mb-1">Due date</label>
            <input
              name="dueDate"
              type="datetime-local"
              value={dueDate}
              onChange={(e) => setDueDate(e.target.value)}
              className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div className="flex items-end">
            <label className="flex items-center gap-2 cursor-pointer">
              <input
                name="isTaxInclusive"
                type="checkbox"
                checked={isTaxInclusive}
                onChange={(e) => setIsTaxInclusive(e.target.checked)}
                className="rounded border-zinc-300 bg-background focus:ring-indigo-500"
              />
              Prices include tax (MRP style)
            </label>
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
        </div>

        <div className="border-t pt-4">
          <h3 className="text-sm font-semibold text-foreground mb-3">Line items</h3>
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

        <div className="flex justify-between pt-4 border-t">
          <div>
            <p className="text-sm text-zinc-600">Subtotal</p>
            <p className="font-semibold">{formatRupees(totals.subtotalPaise)}</p>
          </div>
          <div>
            <p className="text-sm text-zinc-600">Tax</p>
            <p className="font-semibold">{formatRupees(totals.taxPaise)}</p>
          </div>
          <div>
            <p className="text-sm text-zinc-600">Total</p>
            <p className="font-semibold text-foreground">{formatRupees(totals.totalPaise)}</p>
          </div>
        </div>

        <button
          type="submit"
          disabled={isPending || !partyId}
          className="w-full rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
          {isPending ? "Creating invoice..." : "Create invoice"}
        </button>
        <p className="text-xs text-zinc-500 text-center">
          Demo party: Walk-in Customer (9999999999) is seeded.
        </p>
      </form>
    </div>
  );
}
