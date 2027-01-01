"use client";
import { useState } from "react"; import Link from "next/link"; import { taxForIncome } from "@/lib/calculators";
export default function ItPage() {
 const [i,setI]=useState("800000");
 const bands=[{upTo:300000,rate:0},{upTo:600000,rate:5},{upTo:900000,rate:10},{upTo:1200000,rate:15},{upTo:1500000,rate:20},{upTo:Infinity,rate:30}];
 const tax=taxForIncome(Number(i)||0,bands);
 return(<div className="min-h-screen bg-gray-50 py-12 px-4"><div className="max-w-md mx-auto bg-white rounded-lg shadow p-6"><h1 className="text-2xl font-bold text-indigo-700 mb-4">Income Tax Calculator</h1><div className="space-y-4"><div><label className="block text-sm font-medium mb-1">Annual Income (?)</label><input type="number" value={i} onChange={e=>setI(e.target.value)} className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"/></div></div><div className="mt-6 space-y-2 border-t border-zinc-200 pt-4"><div className="flex justify-between"><span className="text-sm text-zinc-500">Estimated Tax</span><span className="font-semibold">?{tax.toFixed(2)}</span></div></div><p className="mt-3 text-xs text-zinc-500">Estimate under new tax regime.</p><Link href="/calculators" className="mt-6 block text-center text-indigo-600 hover:underline text-sm">All calculators</Link></div></div>);
}
