"use client";

import { useActionState, useState, useEffect } from "react";
import Link from "next/link";
import { recordPayment, deletePayment, updatePayment } from "./actions";
import { AppShell } from "@/components/app-shell";
import { formatRupees } from "@/lib/money";

type FormState = {
  ok?: boolean;
  error?: string;
  fieldErrors?: Record<string, string[] | undefined>;
};

const initialState: FormState = { error: undefined, fieldErrors: undefined };

export default function PaymentsPage() {
  const [state, formAction, isPending] = useActionState(
    (recordPayment as unknown as (prev: FormState | null, formData: FormData) => Promise<FormState>),
    initialState,
  );
  const s = state as FormState | null;
  const [payments, setPayments] = useState<Array<{ id: number; party: { name: string; id: number } | null; invoice: { invoiceNumber: string; id: number } | null; amountPaise: number; method: string; paidAt: string; notes: string | null }>>([]);
  const [loading, setLoading] = useState(true);
  const [partyId, setPartyId] = useState("");
  const [invoiceId, setInvoiceId] = useState("");
  const [amount, setAmount] = useState("");
  const [method, setMethod] = useState("cash");
  const [paidAt, setPaidAt] = useState("");
  const [notes, setNotes] = useState("");
  const [editingId, setEditingId] = useState<number | null>(null);
  const [editAmount, setEditAmount] = useState("");
  const [editMethod, setEditMethod] = useState("cash");
  const [editNotes, setEditNotes] = useState("");

  const deletePaymentAction = async (formData: FormData): Promise<void> => {
    await deletePayment(formData);
  };

  const updatePaymentAction = async (formData: FormData): Promise<void> => {
    await updatePayment(formData);
  };

  const load = async () => {
    try {
      const res = await fetch("/api/payments");
      const data = await res.json();
      setPayments(data);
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

  return (
    <AppShell>
      <div className="max-w-4xl">
        <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
          <div>
            <h1 className="text-2xl font-semibold text-foreground">Payments</h1>
            <p className="text-sm text-foreground/70">Record customer payments and allocate to invoices</p>
          </div>
          <Link
            href="/payments/new"
            className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            Record payment
          </Link>
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Payment list</h2>
            {loading ? (
              <span className="text-xs text-zinc-500">Loading...</span>
            ) : (
              <span className="text-xs text-zinc-500">{payments.length} payments</span>
            )}
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Date</th>
                  <th className="px-4 py-3 text-left">Customer</th>
                  <th className="px-4 py-3 text-left">Invoice</th>
                  <th className="px-4 py-3 text-right">Amount</th>
                  <th className="px-4 py-3 text-left">Method</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || payments.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No payments yet."}
                    </td>
                  </tr>
                ) : (
                  payments.map((p) => (
                    <tr key={p.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3">{new Date(p.paidAt).toLocaleDateString("en-IN")}</td>
                      <td className="px-4 py-3">{p.party?.name || "—"}</td>
                      <td className="px-4 py-3">{p.invoice?.invoiceNumber || "—"}</td>
                      <td className="px-4 py-3 text-right font-medium">{formatRupees(p.amountPaise)}</td>
                      <td className="px-4 py-3">
                        <span className="inline-flex items-center rounded-full border border-zinc-200 px-2 py-1 text-xs font-semibold text-zinc-600">
                          {p.method}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-right space-x-1">
                        {editingId === p.id ? (
                          <form action={updatePaymentAction} className="flex items-center gap-1">
                            <input type="hidden" name="id" value={String(p.id)} />
                            <input
                              name="partyId"
                              type="hidden"
                              value={String(p.party?.id ?? "")}
                            />
                            <input
                              name="invoiceId"
                              type="hidden"
                              value={p.invoice?.id ? String(p.invoice.id) : ""}
                            />
                            <input
                              name="amountPaise"
                              type="number"
                              step="0.01"
                              value={editAmount}
                              onChange={(e) => setEditAmount(e.target.value)}
                              className="w-24 rounded border border-zinc-300 bg-background px-2 py-1 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <select
                              name="method"
                              value={editMethod}
                              onChange={(e) => setEditMethod(e.target.value)}
                              className="rounded border border-zinc-300 bg-background px-2 py-1 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >
                              <option value="cash">Cash</option>
                              <option value="upi">UPI</option>
                              <option value="bank">Bank</option>
                              <option value="card">Card</option>
                              <option value="other">Other</option>
                            </select>
                            <button
                              type="submit"
                              disabled={isPending}
                              className="rounded bg-indigo-600 px-2 py-1 text-xs text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none"
                            >
                              Save
                            </button>
                            <button
                              type="button"
                              onClick={() => setEditingId(null)}
                              className="rounded border border-zinc-300 px-2 py-1 text-xs text-zinc-600 hover:bg-zinc-100 focus:outline-none"
                            >
                              Cancel
                            </button>
                          </form>
                        ) : (
                          <>
                            <form action={deletePaymentAction} onSubmit={(e) => e.preventDefault()} className="inline">
                              <input type="hidden" name="id" value={String(p.id)} />
                              <button
                                formAction={deletePaymentAction}
                                className="rounded border border-indigo-200 bg-indigo-50 px-2 py-1 text-xs text-indigo-700 hover:bg-indigo-100 focus:outline-none"
                              >
                                Delete
                              </button>
                            </form>
                            <button
                              onClick={() => {
                                setEditingId(p.id);
                                setEditAmount(String(p.amountPaise / 100));
                                setEditMethod(p.method);
                                setEditNotes(p.notes ?? "");
                              }}
                              className="rounded border border-zinc-300 bg-background px-2 py-1 text-xs text-zinc-600 hover:bg-zinc-100 focus:outline-none"
                            >
                              Edit
                            </button>
                          </>
                        )}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Record payment</h2>
          {s?.error && (
            <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{s.error}</div>
          )}
          {s?.fieldErrors && (
            <ul className="text-sm text-indigo-600 list-disc list-inside space-y-1">
              {Object.entries(s.fieldErrors).map(([field, messages]) => (
                <li key={field}>
                  {field}: {Array.isArray(messages) ? messages.join(", ") : messages}
                </li>
              ))}
            </ul>
          )}
          <form action={formAction} className="grid grid-cols-1 sm:grid-cols-4 gap-4">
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
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Invoice (optional)</label>
              <input
                name="invoiceId"
                value={invoiceId}
                onChange={(e) => setInvoiceId(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                placeholder="Invoice ID"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Amount (₹)</label>
              <input
                name="amountPaise"
                type="number"
                step="0.01"
                value={amount}
                onChange={(e) => setAmount(e.target.value)}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Method</label>
              <select
                name="method"
                value={method}
                onChange={(e) => setMethod(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="cash">Cash</option>
                <option value="upi">UPI</option>
                <option value="bank">Bank transfer</option>
                <option value="card">Card</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Date</label>
              <input
                name="paidAt"
                type="datetime-local"
                value={paidAt}
                onChange={(e) => setPaidAt(e.target.value)}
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
            <button
              type="submit"
              disabled={isPending || !partyId || !amount}
              className="col-span-4 sm:col-span-2 rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              {isPending ? "Recording..." : "Record payment"}
            </button>
          </form>
        </div>
      </div>
    </AppShell>
  );
}
