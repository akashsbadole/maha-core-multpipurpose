"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";

export default function VerifyTwoFactorPage() {
  const router = useRouter();
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  const handleSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(undefined);
    setPending(true);

    const formData = new FormData(event.currentTarget as HTMLFormElement);
    const token = formData.get("token") as string;

    try {
      const res = await fetch("/api/2fa/verify", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ token }),
      });
      const data = await res.json();

      if (!res.ok) {
        setError(data.error || "Invalid verification code");
        return;
      }

      router.push("/dashboard");
    } catch {
      setError("Invalid verification code");
    } finally {
      setPending(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-zinc-50 p-4 sm:p-10">
      <div className="w-full max-w-md bg-white rounded-xl shadow-sm p-6 sm:p-8 border border-zinc-200">
        <h2 className="text-xl font-semibold text-foreground mb-6">Two-Factor Verification</h2>
        <p className="text-sm text-foreground/70 mb-6">
          Enter the verification code from your authenticator app.
        </p>
        {error && (
          <div className="mb-4 rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">
            {error}
          </div>
        )}
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-foreground mb-1">Verification Code</label>
            <input
              name="token"
              type="text"
              required
              maxLength={6}
              autoComplete="one-time-code"
              className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
          </div>
          <button
            type="submit"
            disabled={pending}
            className="w-full rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            {pending ? "Verifying..." : "Verify"}
          </button>
        </form>
      </div>
    </div>
  );
}
