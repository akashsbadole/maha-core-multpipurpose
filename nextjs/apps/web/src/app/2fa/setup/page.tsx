"use client";

import { useState, useEffect } from "react";
import { useRouter } from "next/navigation";

export default function TwoFactorSetupPage() {
  const router = useRouter();
  const [secret, setSecret] = useState<string>("");
  const [otpauth, setOtpauth] = useState<string>("");
  const [step, setStep] = useState<"generate" | "verify" | "done">("generate");
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);
  const [token, setToken] = useState("");

  useEffect(() => {
    if (step === "generate") {
      (async () => {
        try {
          const res = await fetch("/api/2fa/setup");
          const data = await res.json();
          if (!res.ok || data.error) {
            setError(data.error || "Failed to generate 2FA secret");
          } else {
            setSecret(data.secret || "");
            setOtpauth(data.otpauth || "");
          }
        } catch {
          setError("Failed to generate 2FA secret");
        }
      })();
    }
  }, [step]);

  const handleVerify = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(undefined);
    setPending(true);

    try {
      const res = await fetch("/api/2fa/setup", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ token }),
      });
      const data = await res.json();

      if (!res.ok) {
        setError(data.error || "Invalid verification code");
        return;
      }

      setStep("done");
    } catch {
      setError("Failed to enable 2FA");
    } finally {
      setPending(false);
    }
  };

  if (step === "done") {
    return (
      <div className="min-h-screen flex items-center justify-center bg-zinc-50 p-4 sm:p-10">
        <div className="w-full max-w-md bg-white rounded-xl shadow-sm p-6 sm:p-8 border border-zinc-200 text-center">
          <h2 className="text-xl font-semibold text-foreground mb-2">2FA Enabled</h2>
          <p className="text-sm text-foreground/70 mb-6">Two-factor authentication is now active.</p>
          <button
            onClick={() => router.push("/dashboard")}
            className="w-full rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            Go to Dashboard
          </button>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen flex items-center justify-center bg-zinc-50 p-4 sm:p-10">
      <div className="w-full max-w-md bg-white rounded-xl shadow-sm p-6 sm:p-8 border border-zinc-200">
        <h2 className="text-xl font-semibold text-foreground mb-6">Set Up Two-Factor Authentication</h2>
        <p className="text-sm text-foreground/70 mb-4">
          Scan the QR code with your authenticator app (Google Authenticator, Authy, etc.).
        </p>

        {error && (
          <div className="mb-4 rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">
            {error}
          </div>
        )}

        {step === "generate" && secret && otpauth && (
          <>
            <div className="mb-6">
              <label className="block text-sm font-medium text-foreground mb-1">Secret Key</label>
              <input
                type="text"
                value={secret}
                readOnly
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm text-mono break-all focus:outline-none"
              />
            </div>

            <div className="mb-6">
              <img
                src={`https://chart.googleapis.com/chart?chs=200x200&chld=L|0&chl=${encodeURIComponent(otpauth)}&choe=UTF-8`}
                alt="QR Code"
                className="mx-auto mb-4"
              />
              <p className="text-xs text-zinc-500 text-center">Scan with your authenticator app</p>
            </div>

            <form onSubmit={handleVerify} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Verification Code</label>
                <input
                  name="token"
                  type="text"
                  required
                  maxLength={6}
                  autoComplete="one-time-code"
                  value={token}
                  onChange={(e) => setToken(e.target.value)}
                  className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
              </div>
              <button
                type="submit"
                disabled={pending}
                className="w-full rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                {pending ? "Verifying..." : "Verify & Enable"}
              </button>
            </form>
          </>
        )}
      </div>
    </div>
  );
}
