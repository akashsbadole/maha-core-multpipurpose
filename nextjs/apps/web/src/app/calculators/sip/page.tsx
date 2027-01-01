"use client";

import { useState } from "react";
import Link from "next/link";
import { sippMonthly, stepUpSip } from "@/lib/calculators";

export default function SipPage() {
  const [monthly, setMonthly] = useState("5000");
  const [rate, setRate] = useState("12");
  const [years, setYears] = useState("10");
  const [stepUp, setStepUp] = useState("0");

  const m = Number(monthly) || 0;
  const r = Number(rate) || 0;
  const y = Number(years) || 0;
  const su = Number(stepUp) || 0;

  const result = su > 0 ? stepUpSip(m, r, y, su) : sippMonthly(m, r, y);

  return (
    <div className="min-h-screen bg-gray-50 py-12 px-4">
      <div className="max-w-md mx-auto bg-white rounded-lg shadow p-6">
        <h1 className="text-2xl font-bold text-indigo-700 mb-4">SIP Calculator</h1>
        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium mb-1">Monthly Investment (₹)</label>
            <input type="number" value={monthly} onChange={(e) => setMonthly(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">Annual Return Rate (%)</label>
            <input type="number" step="0.1" value={rate} onChange={(e) => setRate(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">Duration (years)</label>
            <input type="number" value={years} onChange={(e) => setYears(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">Step-Up (%/year, optional)</label>
            <input type="number" value={stepUp} onChange={(e) => setStepUp(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
        </div>
        <div className="mt-6 space-y-2 border-t border-zinc-200 pt-4">
          <div className="flex justify-between"><span className="text-sm text-zinc-500">Invested</span><span className="font-semibold">₹{m * 12 * y}</span></div>
          <div className="flex justify-between"><span className="text-sm text-zinc-500">Estimated Value</span><span className="font-semibold">₹{result.toFixed(2)}</span></div>
        </div>
        <Link href="/calculators" className="mt-6 block text-center text-indigo-600 hover:underline text-sm">All calculators</Link>
      </div>
    </div>
  );
}
