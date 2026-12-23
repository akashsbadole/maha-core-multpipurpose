"use client";

import { useActionState, useState, useEffect } from "react";
import Link from "next/link";
import { createParty, type PartyInput } from "./actions";
import { AppShell } from "@/components/app-shell";
import { formatRupees } from "@/lib/money";

type FormState = {
  ok?: boolean;
  error?: string;
  fieldErrors?: Record<string, string[] | undefined>;
};

const initialState: FormState = { error: undefined, fieldErrors: undefined };

export default function PartiesPage() {
  const [state, formAction, isPending] = useActionState(
    async (_prevState: FormState | null, formData: FormData) => createParty(formData),
    initialState,
  );
  const [parties, setParties] = useState<Array<PartyInput & { id: number; createdAt: string }>>([]);
  const [loading, setLoading] = useState(true);
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [email, setEmail] = useState("");
  const [address, setAddress] = useState("");
  const [gstin, setGstin] = useState("");
  const [openingBalance, setOpeningBalance] = useState("");

  const load = async () => {
    try {
      const res = await fetch("/api/parties");
      const data = await res.json();
      setParties(data);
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
            <h1 className="text-2xl font-semibold text-foreground">Customers</h1>
            <p className="text-sm text-foreground/70">Parties, GSTIN, opening balance</p>
          </div>
          <Link
            href="/parties/new"
            className="rounded bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            Add customer
          </Link>
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Customer list</h2>
            {loading ? (
              <span className="text-xs text-zinc-500">Loading...</span>
            ) : (
              <span className="text-xs text-zinc-500">{parties.length} customers</span>
            )}
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Name</th>
                  <th className="px-4 py-3 text-left">Phone</th>
                  <th className="px-4 py-3 text-left">Email</th>
                  <th className="px-4 py-3 text-left">GSTIN</th>
                  <th className="px-4 py-3 text-right">Opening Balance</th>
                  <th className="px-4 py-3 text-left">Invoices</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || parties.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No customers yet."}
                    </td>
                  </tr>
                ) : (
                  parties.map((p) => (
                    <tr key={p.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3 font-medium">{p.name}</td>
                      <td className="px-4 py-3">{p.phone || "—"}</td>
                      <td className="px-4 py-3">{p.email || "—"}</td>
                      <td className="px-4 py-3">{p.gstin || "—"}</td>
                      <td className="px-4 py-3 text-right font-medium">{formatRupees(p.openingBalancePaise)}</td>
                      <td className="px-4 py-3">
                        <Link
                          href={`/invoices?party=${p.id}`}
                          className="text-blue-600 text-sm hover:underline"
                        >
                          View invoices
                        </Link>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Add customer</h2>
          {state?.error && (
            <div className="rounded-md bg-red-50 p-3 text-sm text-red-700 border border-red-100">{state.error}</div>
          )}
          {state?.fieldErrors && (
            <ul className="text-sm text-red-600 list-disc list-inside space-y-1">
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
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Phone</label>
              <input
                name="phone"
                type="tel"
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Email</label>
              <input
                name="email"
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div className="col-span-4 sm:col-span-2">
              <label className="block text-sm font-medium text-foreground mb-1">Address</label>
              <input
                name="address"
                value={address}
                onChange={(e) => setAddress(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">GSTIN</label>
              <input
                name="gstin"
                value={gstin}
                onChange={(e) => setGstin(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Opening Balance (₹)</label>
              <input
                name="openingBalancePaise"
                type="number"
                step="0.01"
                value={openingBalance}
                onChange={(e) => setOpeningBalance(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <button
              type="submit"
              disabled={isPending || !name}
              className="col-span-4 sm:col-span-2 rounded bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              {isPending ? "Adding..." : "Add customer"}
            </button>
          </form>
        </div>
      </div>
    </AppShell>
  );
}