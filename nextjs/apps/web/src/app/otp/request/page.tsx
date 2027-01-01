"use client";

import { useState } from "react";
import Link from "next/link";

export default function OtpRequestPage() {
  const [phone, setPhone] = useState("");
  const [channel, setChannel] = useState("email");
  const [message, setMessage] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setLoading(true);
    setMessage(null);
    try {
      const res = await fetch("/api/otp/request", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ phone, channel }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || "Request failed");
      setMessage(data.code ? `OTP sent. Code (dev): ${data.code}` : "OTP sent.");
    } catch (err) {
      setMessage((err as Error).message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="min-h-screen flex items-center justify-center bg-gray-50 px-4">
      <div className="w-full max-w-md bg-white rounded-lg shadow p-6">
        <h1 className="text-2xl font-bold text-indigo-700 mb-4">Request OTP</h1>
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm font-medium mb-1">Phone / Email</label>
            <input
              type="text"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              required
              className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <div>
            <label className="block text-sm font-medium mb-1">Channel</label>
            <select
              value={channel}
              onChange={(e) => setChannel(e.target.value)}
              className="w-full rounded border border-zinc-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              <option value="email">Email (free)</option>
              <option value="sms">SMS (paid)</option>
              <option value="whatsapp">WhatsApp (paid)</option>
            </select>
          </div>
          <button
            type="submit"
            disabled={loading}
            className="w-full rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700"
          >
            {loading ? "Sending..." : "Send OTP"}
          </button>
        </form>
        {message && <p className="mt-4 text-sm text-zinc-600">{message}</p>}
        <p className="mt-4 text-sm">
          <Link href="/otp/verify" className="text-indigo-600 hover:underline">Verify OTP</Link>
        </p>
      </div>
    </div>
  );
}
