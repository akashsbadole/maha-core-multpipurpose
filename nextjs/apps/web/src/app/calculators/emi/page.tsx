"use client";

import { useState } from "react";
import Link from "next/link";
import { emi } from "@/lib/calculators";

export default function EmiPage() {
  const [principal, setPrincipal] = useState("5000000");
  const [rate, setRate] = useState("9");
  const [years, setYears] = useState("20");

  const p = Number(principal) || 0;
  const r = Number(rate) || 0;
  const y = Number(years) || 0;
  const result = emi(p, r, y * 12);

  return (
    <div className="min-h-screen bg-gray-50 py-12 px-4">
      <div className="max-w-md mx-auto bg-white rounded-lg shadow p-6">
        <h1 className="text-2xl font-bold text-indigo-700 mb-4">EMI Calculator</h1>
        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium mb-1">Loan Amount (₹)</label>
            <input type="number" value={principal} onChange={(e) => setPrincipal(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">Annual Interest Rate (%)</label>
            <input type="number" step="0.1" value={rate} onChange={(e) => setRate(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">Loan Tenure (years)</label>
            <input type="number" value={years} onChange={(e) => setYears(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
        </div>
        <div className="mt-6 space-y-2 border-t border-zinc-200 pt-4">
          <div className="flex justify-between"><span className="text-sm text-zinc-500">Monthly EMI</span><span className="font-semibold">₹{result.emi.toFixed(2)}</span></div>
          <div className="flex justify-between"><span className="text-sm text-zinc-500">Total Payment</span><span className="font-semibold">₹{result.total.toFixed(2)}</span></div>
          <div className="flex justify-between"><span className="text-sm text-zinc-500">Total Interest</span><span className="font-semibold text-indigo-700">₹{result.interest.toFixed(2)}</span></div>
        </div>
        <Link href="/calculators" className="mt-6 block text-center text-indigo-600 hover:underline text-sm">All calculators</Link>
      </div>
    </div>
  );
}
