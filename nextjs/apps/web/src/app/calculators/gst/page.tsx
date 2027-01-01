"use client";

import { useState } from "react";
import Link from "next/link";
import { gst } from "@/lib/calculators";

export default function GstPage() {
  const [amount, setAmount] = useState("100000");
  const [rate, setRate] = useState("18");
  const [inclusive, setInclusive] = useState(false);

  const result = gst(Number(amount) || 0, Number(rate) || 0, inclusive);

  return (
    <div className="min-h-screen bg-gray-50 py-12 px-4">
      <div className="max-w-md mx-auto bg-white rounded-lg shadow p-6">
        <h1 className="text-2xl font-bold text-indigo-700 mb-4">GST Calculator</h1>
        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium mb-1">Amount (₹)</label>
            <input type="number" step="0.01" value={amount} onChange={(e) => setAmount(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">GST Rate (%)</label>
            <input type="number" step="0.25" value={rate} onChange={(e) => setRate(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
          </div>
          <label className="flex items-center gap-2 text-sm">
            <input type="checkbox" checked={inclusive} onChange={(e) => setInclusive(e.target.checked)} />
            Amount is GST-inclusive
          </label>
        </div>
        <div className="mt-6 space-y-2 border-t border-zinc-200 pt-4">
          <div className="flex justify-between"><span className="text-sm text-zinc-500">Taxable</span><span className="font-semibold">₹{result.taxable.toFixed(2)}</span></div>
          <div className="flex justify-between"><span className="text-sm text-zinc-500">GST</span><span className="font-semibold">₹{result.tax.toFixed(2)}</span></div>
          <div className="flex justify-between"><span className="text-sm text-zinc-500">Total</span><span className="font-semibold">₹{result.total.toFixed(2)}</span></div>
        </div>
        <Link href="/calculators" className="mt-6 block text-center text-indigo-600 hover:underline text-sm">All calculators</Link>
      </div>
    </div>
  );
}
