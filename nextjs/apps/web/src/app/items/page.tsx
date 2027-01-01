"use client";

import { useActionState, useState, useEffect } from "react";
import Link from "next/link";
import { createItem } from "./actions";
import { AppShell } from "@/components/app-shell";
import { formatRupees } from "@/lib/money";

type FormState = {
  ok?: boolean;
  error?: string;
  fieldErrors?: Record<string, string[] | undefined>;
};

const initialState: FormState = { error: undefined, fieldErrors: undefined };

export default function ItemsPage() {
  const [state, formAction, isPending] = useActionState(
    async (_prevState: FormState | null, formData: FormData) => createItem(formData),
    initialState,
  );
  const [items, setItems] = useState<Array<{ id: number; name: string; hsnSac: string | null; defaultRatePaise: number; defaultTaxRatePercent: number; unit: string; createdAt: string }>>([]);
  const [loading, setLoading] = useState(true);
  const [name, setName] = useState("");
  const [hsnSac, setHsnSac] = useState("");
  const [unit, setUnit] = useState("pcs");
  const [rate, setRate] = useState("");
  const [tax, setTax] = useState("");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [total, setTotal] = useState(0);
  const limit = 20;

  const load = async (q = search, p = page) => {
    try {
      const res = await fetch(`/api/items?q=${encodeURIComponent(q)}&page=${p}&limit=${limit}`);
      const data = await res.json();
      setItems(data.items ?? []);
      setTotal(data.total ?? 0);
    } catch {
      // ignored
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    load(search, page);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [search, page]);

  return (
    <AppShell>
      <div className="max-w-4xl">
        <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
          <div>
            <h1 className="text-2xl font-semibold text-foreground">Items & Services</h1>
            <p className="text-sm text-foreground/70">HSN/SAC, default rate and tax</p>
          </div>
          <Link
            href="/items/new"
            className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            Add item
          </Link>
        </div>

        <div className="mb-4">
          <input
            type="text"
            placeholder="Search items..."
            value={search}
            onChange={(e) => { setSearch(e.target.value); setPage(1); }}
            className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
          />
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Item list</h2>
            {loading ? (
              <span className="text-xs text-zinc-500">Loading...</span>
            ) : (
              <span className="text-xs text-zinc-500">{total} items</span>
            )}
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Item</th>
                  <th className="px-4 py-3 text-left">HSN/SAC</th>
                  <th className="px-4 py-3 text-left">Unit</th>
                  <th className="px-4 py-3 text-right">Default Rate</th>
                  <th className="px-4 py-3 text-right">Tax %</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || items.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No items yet."}
                    </td>
                  </tr>
                ) : (
                  items.map((it) => (
                    <tr key={it.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3 font-medium">{it.name}</td>
                      <td className="px-4 py-3">{it.hsnSac || "—"}</td>
                      <td className="px-4 py-3">{it.unit}</td>
                      <td className="px-4 py-3 text-right">{formatRupees(it.defaultRatePaise)}</td>
                      <td className="px-4 py-3 text-right">{it.defaultTaxRatePercent.toFixed(2)}%</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
          <div className="px-4 py-3 border-t border-zinc-200 flex justify-between items-center text-xs text-zinc-500">
            <span>{total} total</span>
            <div className="flex gap-2">
              <button
                onClick={() => setPage((p) => Math.max(1, p - 1))}
                disabled={page <= 1}
                className="px-3 py-1 rounded border disabled:opacity-50"
              >
                Prev
              </button>
              <span>Page {page} of {Math.max(1, Math.ceil(total / limit))}</span>
              <button
                onClick={() => setPage((p) => (p * limit < total ? p + 1 : p))}
                disabled={page * limit >= total}
                className="px-3 py-1 rounded border disabled:opacity-50"
              >
                Next
              </button>
            </div>
          </div>
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Add item</h2>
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
          <form action={formAction} className="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div className="col-span-4 sm:col-span-2">
              <label className="block text-sm font-medium text-foreground mb-1">Name</label>
              <input
                name="name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">HSN / SAC</label>
              <input
                name="hsnSac"
                value={hsnSac}
                onChange={(e) => setHsnSac(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Unit</label>
              <input
                name="unit"
                value={unit}
                onChange={(e) => setUnit(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Default Rate (₹)</label>
              <input
                name="defaultRatePaise"
                type="number"
                step="0.01"
                value={rate}
                onChange={(e) => setRate(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Tax %</label>
              <input
                name="defaultTaxRatePercent"
                type="number"
                step="0.25"
                min="0"
                max="100"
                value={tax}
                onChange={(e) => setTax(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <button
              type="submit"
              disabled={isPending || !name}
              className="col-span-4 sm:col-span-2 rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              {isPending ? "Adding..." : "Add item"}
            </button>
          </form>
        </div>
      </div>
    </AppShell>
  );
}
