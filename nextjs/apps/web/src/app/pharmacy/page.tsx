"use client";

import { useActionState, useState, useEffect } from "react";
import { createMedicine, addBatch } from "./actions";
import { AppShell } from "@/components/app-shell";
import { formatRupees } from "@/lib/money";

type FormState = { ok?: boolean; error?: string; fieldErrors?: Record<string, string[] | undefined> };
const initialState: FormState = { error: undefined, fieldErrors: undefined };

export default function PharmacyPage() {
  const [medState, medFormAction, medPending] = useActionState(
    (createMedicine as unknown as (prev: FormState | null, fd: FormData) => Promise<FormState>),
    initialState,
  );
  const [batchState, batchFormAction, batchPending] = useActionState(
    (addBatch as unknown as (prev: FormState | null, fd: FormData) => Promise<FormState>),
    initialState,
  );

  const [medicines, setMedicines] = useState<Array<{
    id: number;
    name: string;
    unit: string;
    minStock: number;
    batches: Array<{ id: number; batchNumber: string; expiryDate: string; quantity: number; ratePaise: number }>;
  }>>([]);
  const [loading, setLoading] = useState(true);
  const [name, setName] = useState("");
  const [unit, setUnit] = useState("pcs");
  const [minStock, setMinStock] = useState("");
  const [hsnSac, setHsnSac] = useState("");
  const [batchMedicineId, setBatchMedicineId] = useState("");
  const [batchNumber, setBatchNumber] = useState("");
  const [expiryDate, setExpiryDate] = useState("");
  const [quantity, setQuantity] = useState("");
  const [rate, setRate] = useState("");

  const load = async () => {
    try {
      const res = await fetch("/api/pharmacy/medicines");
      const data = await res.json();
      setMedicines(data);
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

  const today = new Date();

  return (
    <AppShell>
      <div className="max-w-4xl">
        <div className="mb-6">
          <h1 className="text-2xl font-semibold text-foreground">Pharmacy</h1>
          <p className="text-sm text-foreground/70">Medicines, batches, expiry (FEFO)</p>
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Medicine list</h2>
            {loading ? (
              <span className="text-xs text-zinc-500">Loading...</span>
            ) : (
              <span className="text-xs text-zinc-500">{medicines.length} medicines</span>
            )}
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Medicine</th>
                  <th className="px-4 py-3 text-left">Unit</th>
                  <th className="px-4 py-3 text-right">Min stock</th>
                  <th className="px-4 py-3 text-left">Batches (FEFO)</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || medicines.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No medicines yet."}
                    </td>
                  </tr>
                ) : (
                  medicines.map((m) => (
                    <tr key={m.id} className="hover:bg-zinc-50/50 align-top">
                      <td className="px-4 py-3 font-medium">{m.name}</td>
                      <td className="px-4 py-3">{m.unit}</td>
                      <td className="px-4 py-3 text-right">{m.minStock}</td>
                      <td className="px-4 py-3">
                        {m.batches.length === 0 ? (
                          <span className="text-zinc-400 text-xs">No batches</span>
                        ) : (
                          <div className="space-y-1">
                            {m.batches.map((b) => {
                              const expired = new Date(b.expiryDate) < today;
                              const nearExpiry = !expired && new Date(b.expiryDate) < new Date(today.getTime() + 30 * 24 * 60 * 60 * 1000);
                              return (
                                <div key={b.id} className={`text-xs rounded px-2 py-1 ${expired ? "bg-indigo-50 text-indigo-700" : nearExpiry ? "bg-amber-50 text-amber-700" : "bg-zinc-50 text-zinc-700"}`}>
                                  {b.batchNumber} · exp {new Date(b.expiryDate).toLocaleDateString("en-IN")} · qty {b.quantity} · {formatRupees(b.ratePaise)}
                                </div>
                              );
                            })}
                          </div>
                        )}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
            <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Add medicine</h2>
            {medState?.error && (
              <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{medState.error}</div>
            )}
            {medState?.fieldErrors && (
              <ul className="text-sm text-indigo-600 list-disc list-inside space-y-1">
                {Object.entries(medState.fieldErrors).map(([field, messages]) => (
                  <li key={field}>{field}: {Array.isArray(messages) ? messages.join(", ") : messages}</li>
                ))}
              </ul>
            )}
            <form action={medFormAction} className="space-y-4">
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
                <label className="block text-sm font-medium text-foreground mb-1">Min stock</label>
                <input name="minStock" type="number" value={minStock} onChange={(e) => setMinStock(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <button type="submit" disabled={medPending || !name} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {medPending ? "Adding..." : "Add medicine"}
              </button>
            </form>
          </div>

          <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
            <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Add batch</h2>
            {batchState?.error && (
              <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{batchState.error}</div>
            )}
            <form action={batchFormAction} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Medicine</label>
                <select name="medicineId" value={batchMedicineId} onChange={(e) => setBatchMedicineId(e.target.value)} required className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  <option value="">Select medicine</option>
                  {medicines.map((m) => (
                    <option key={m.id} value={String(m.id)}>{m.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Batch number</label>
                <input name="batchNumber" value={batchNumber} onChange={(e) => setBatchNumber(e.target.value)} required className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Expiry date</label>
                <input name="expiryDate" type="date" value={expiryDate} onChange={(e) => setExpiryDate(e.target.value)} required className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Quantity</label>
                <input name="quantity" type="number" value={quantity} onChange={(e) => setQuantity(e.target.value)} required className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Rate (₹)</label>
                <input name="rate" type="number" step="0.01" value={rate} onChange={(e) => setRate(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <button type="submit" disabled={batchPending || !batchMedicineId || !batchNumber || !expiryDate || !quantity} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {batchPending ? "Adding..." : "Add batch"}
              </button>
            </form>
          </div>
        </div>

        <p className="text-xs text-zinc-500 text-center mt-6">
          Pharmacy module template: medicines, batches, expiry tracking with FEFO ordering. Other verticals (clinic, dairy, coaching, gym, events, retail, transport, tailor, salon, agri, builder, photographer, broker, driving school, society) follow the same pattern.
        </p>
      </div>
    </AppShell>
  );
}
