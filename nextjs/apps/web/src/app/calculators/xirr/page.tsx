"use client";
import { useState, useEffect } from "react";
import Link from "next/link";
import { xirr } from "@/lib/calculators";

export default function XirrPage() {
  const [cf, setCf] = useState("-100000|2025-01-01,120000|2026-01-01");
  const [res, setRes] = useState<number | null>(null);
  const run = () => {
    const parts = cf.split(",").map((x) => {
      const [a, d] = x.split("|");
      return { date: new Date(d), amount: Number(a) };
    });
    setRes(xirr(parts));
  };
  useEffect(() => { run(); }, [cf]);
  return (
    <div className="min-h-screen bg-gray-50 py-12 px-4">
      <div className="max-w-md mx-auto bg-white rounded-lg shadow p-6">
        <h1 className="text-2xl font-bold text-indigo-700 mb-4">XIRR Calculator</h1>
        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium mb-1">Cash flows (amount\|date, comma separated)</label>
            <textarea value={cf} onChange={(e) => setCf(e.target.value)} rows={4} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <button onClick={run} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Calculate
          </button>
        </div>
        <div className="mt-6 space-y-2 border-t border-zinc-200 pt-4">
          {res !== null && (
            <div className="flex justify-between">
              <span className="text-sm text-zinc-500">XIRR</span>
              <span className="font-semibold">{res.toFixed(2)}%</span>
            </div>
          )}
        </div>
        <Link href="/calculators" className="mt-6 block text-center text-indigo-600 hover:underline text-sm">
          All calculators
        </Link>
      </div>
    </div>
  );
}
