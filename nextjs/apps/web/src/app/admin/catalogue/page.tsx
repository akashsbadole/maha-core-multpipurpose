"use client";

import { useState, useEffect } from "react";
import { AppShell } from "@/components/app-shell";

interface Entry {
  id: number;
  name: string;
  category: string | null;
  pricePaise: number;
  isActive: boolean;
  isPublished: boolean;
}

export default function CatalogueAdminPage() {
  const [entries, setEntries] = useState<Entry[]>([]);
  const [name, setName] = useState("");
  const [price, setPrice] = useState("");
  const [loading, setLoading] = useState(true);

  const load = async () => {
    try {
      const res = await fetch("/api/catalogue");
      const data = await res.json();
      setEntries(data.entries ?? []);
    } catch {
      // ignored
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, []);

  async function handleCreate(e: React.FormEvent) {
    e.preventDefault();
    try {
      const res = await fetch("/api/catalogue", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ name, pricePaise: Math.round((Number(price) || 0) * 100) }),
      });
      if (!res.ok) return;
      setName(""); setPrice("");
      load();
    } catch {
      // ignored
    }
  }

  async function toggle(id: number) {
    try {
      await fetch(`/api/catalogue/${id}/toggle`, { method: "POST" });
      load();
    } catch {
      // ignored
    }
  }

  return (
    <AppShell>
      <div className="p-6 sm:p-8 max-w-5xl space-y-6">
        <h1 className="text-2xl font-semibold text-foreground">Catalogue</h1>

        <form onSubmit={handleCreate} className="rounded border border-zinc-200 bg-white shadow-sm p-6 grid grid-cols-1 sm:grid-cols-4 gap-4">
          <div className="col-span-4 sm:col-span-2">
            <label className="block text-sm font-medium mb-1">Name</label>
            <input value={name} onChange={(e) => setName(e.target.value)} required className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">Price (₹)</label>
            <input type="number" step="0.01" value={price} onChange={(e) => setPrice(e.target.value)} required className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <button type="submit" className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            Add entry
          </button>
        </form>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200"><h2 className="text-sm font-semibold">Entries</h2></div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Name</th>
                  <th className="px-4 py-3 text-left">Category</th>
                  <th className="px-4 py-3 text-right">Price</th>
                  <th className="px-4 py-3 text-left">Active</th>
                  <th className="px-4 py-3 text-left">Published</th>
                  <th className="px-4 py-3 text-left">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || entries.length === 0 ? (
                  <tr><td colSpan={6} className="px-4 py-8 text-center text-zinc-500">{loading ? "Loading..." : "No entries."}</td></tr>
                ) : (
                  entries.map((e) => (
                    <tr key={e.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3 font-medium">{e.name}</td>
                      <td className="px-4 py-3">{e.category || "—"}</td>
                      <td className="px-4 py-3 text-right">₹{(e.pricePaise / 100).toFixed(2)}</td>
                      <td className="px-4 py-3">{e.isActive ? "Yes" : "No"}</td>
                      <td className="px-4 py-3">{e.isPublished ? "Yes" : "No"}</td>
                      <td className="px-4 py-3">
                        <button onClick={() => toggle(e.id)} className="text-indigo-600 hover:underline text-sm">Toggle</button>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </AppShell>
  );
}
