"use client";

import { useActionState, useState, useEffect } from "react";
import Link from "next/link";
import { createProduct, createRetailSale } from "./actions";
import { AppShell } from "@/components/app-shell";
import { formatRupees } from "@/lib/money";

type FormState = { ok?: boolean; error?: string; fieldErrors?: Record<string, string[] | undefined>; invoiceNumber?: string };
const initialState: FormState = { error: undefined, fieldErrors: undefined };

type Line = { description: string; productId: number | null; quantity: number; ratePaise: number; taxRatePercent: number };

export default function RetailPage() {
  const [productState, productFormAction, productPending] = useActionState(
    (createProduct as unknown as (prev: FormState | null, fd: FormData) => Promise<FormState>),
    initialState,
  );
  const [saleState, saleFormAction, salePending] = useActionState(
    (createRetailSale as unknown as (prev: FormState | null, fd: FormData) => Promise<FormState>),
    initialState,
  );

  const [data, setData] = useState<{ products: Array<{ id: number; name: string; unit: string; stockQty: number }>; sales: Array<{ id: number; invoiceNumber: string; party: { id: number; name: string } | null; status: string; totalPaise: number; createdAt: string }> } | null>(null);
  const [loading, setLoading] = useState(true);
  const [name, setName] = useState("");
  const [hsnSac, setHsnSac] = useState("");
  const [unit, setUnit] = useState("pcs");
  const [stockQty, setStockQty] = useState("");
  const [minStock, setMinStock] = useState("");
  const [partyId, setPartyId] = useState("");
  const [paymentMode, setPaymentMode] = useState("cash");
  const [lines, setLines] = useState<Line[]>([{ description: "", productId: null, quantity: 1, ratePaise: 0, taxRatePercent: 0 }]);

  const load = async () => {
    try {
      const res = await fetch("/api/retail");
      const d = await res.json();
      setData(d);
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

  function addLine() { setLines([...lines, { description: "", productId: null, quantity: 1, ratePaise: 0, taxRatePercent: 0 }]); }
  function removeLine(i: number) { if (lines.length === 1) return; setLines(lines.filter((_, idx) => idx !== i)); }
  function updateLine(i: number, field: keyof Line, value: string | number) {
    const next = [...lines]; next[i] = { ...next[i], [field]: value }; setLines(next);
  }

  function handleSubmit(event: React.FormEvent) {
    event.preventDefault();
    const formData = new FormData();
    formData.append("partyId", partyId);
    formData.append("paymentMode", paymentMode);
    lines.forEach((l) => formData.append("lines", JSON.stringify(l)));
    saleFormAction(formData);
  }

  return (
    <AppShell>
      <div className="max-w-4xl">
        <div className="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
          <div>
            <h1 className="text-2xl font-semibold text-foreground">Retail</h1>
            <p className="text-sm text-foreground/70">Fast billing, products, udhari / promise sales</p>
          </div>
          <Link
            href="/retail"
            className="text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:underline"
          >
            Refresh
          </Link>
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Recent sales</h2>
            <span className="text-xs text-zinc-500">{data?.sales.length ?? 0} sales</span>
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Sale</th>
                  <th className="px-4 py-3 text-left">Customer</th>
                  <th className="px-4 py-3 text-left">Mode</th>
                  <th className="px-4 py-3 text-right">Total</th>
                  <th className="px-4 py-3 text-left">Created</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || !data?.sales?.length ? (
                  <tr>
                    <td colSpan={5} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No sales yet."}
                    </td>
                  </tr>
                ) : (
                  data.sales.map((s) => (
                    <tr key={s.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3 font-medium">{s.invoiceNumber}</td>
                      <td className="px-4 py-3">{s.party?.name || "Walk-in"}</td>
                      <td className="px-4 py-3">{s.status}</td>
                      <td className="px-4 py-3 text-right font-medium">{formatRupees(s.totalPaise)}</td>
                      <td className="px-4 py-3">{new Date(s.createdAt).toLocaleDateString("en-IN")}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
            <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Add product</h2>
            {productState?.error && (
              <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{productState.error}</div>
            )}
            {productState?.fieldErrors && (
              <ul className="text-sm text-indigo-600 list-disc list-inside space-y-1">
                {Object.entries(productState.fieldErrors).map(([field, messages]) => (
                  <li key={field}>{field}: {Array.isArray(messages) ? messages.join(", ") : messages}</li>
                ))}
              </ul>
            )}
            <form action={productFormAction} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Name</label>
                <input name="name" value={name} onChange={(e) => setName(e.target.value)} required className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">HSN / SAC</label>
                <input name="hsnSac" value={hsnSac} onChange={(e) => setHsnSac(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Unit</label>
                <input name="unit" value={unit} onChange={(e) => setUnit(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Stock qty</label>
                <input name="stockQty" type="number" value={stockQty} onChange={(e) => setStockQty(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Min stock</label>
                <input name="minStock" type="number" value={minStock} onChange={(e) => setMinStock(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <button type="submit" disabled={productPending || !name} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {productPending ? "Adding..." : "Add product"}
              </button>
            </form>
          </div>

          <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
            <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Fast billing</h2>
            {saleState?.error && (
              <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{saleState.error}</div>
            )}
            {saleState?.ok && saleState.invoiceNumber && (
              <div className="rounded-md bg-green-50 p-3 text-sm text-green-700 border border-green-100">
                Sale completed · {saleState.invoiceNumber}
              </div>
            )}
            <form onSubmit={handleSubmit} className="space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-sm font-medium text-foreground mb-1">Customer (optional)</label>
                  <select name="partyId" value={partyId} onChange={(e) => setPartyId(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Walk-in</option>
                    {data?.sales.map((s) => s.party?.id ? <option key={s.party.id} value={String(s.party.id)}>{s.party.name}</option> : null)}
                  </select>
                </div>
                <div>
                  <label className="block text-sm font-medium text-foreground mb-1">Payment mode</label>
                  <select name="paymentMode" value={paymentMode} onChange={(e) => setPaymentMode(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="bank">Bank</option>
                    <option value="card">Card</option>
                    <option value="udhari">Udhari (credit)</option>
                    <option value="promise">Promise to pay</option>
                  </select>
                </div>
              </div>
              <div className="border-t pt-4">
                <h3 className="text-sm font-semibold text-foreground mb-3">Items</h3>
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
                  <button type="button" onClick={addLine} className="rounded border border-zinc-300 bg-background px-3 py-1.5 text-sm text-zinc-600 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    Add line
                  </button>
                </div>
              </div>
              <div className="flex justify-end pt-2 border-t">
                <p className="font-semibold">{formatRupees(totals)}</p>
              </div>
              <button type="submit" disabled={salePending || !partyId} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {salePending ? "Billing..." : "Complete sale"}
              </button>
            </form>
          </div>
        </div>

        <p className="text-xs text-zinc-500 text-center mt-6">
          Retail module template: products, fast billing, udhari/promise status. Remaining verticals (coaching, gym, events, tailor, salon, agri, dairy, transport, builder, photographer, broker, driving school, society) follow the same pattern.
        </p>
      </div>
    </AppShell>
  );
}
