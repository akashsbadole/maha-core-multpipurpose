"use client";

import { useActionState, useState, useEffect } from "react";
import Link from "next/link";
import { updateTenantSettings } from "./actions";
import { AppShell } from "@/components/app-shell";
import { t } from "@/lib/i18n";
import { useAppStore } from "@/lib/store";

type FormState = {
  ok?: boolean;
  error?: string;
  fieldErrors?: Record<string, string[] | undefined>;
};

const initialState: FormState = { error: undefined, fieldErrors: undefined };

export default function SettingsPage() {
  const [state, formAction, isPending] = useActionState(
    async (_prevState: FormState | null, formData: FormData) => updateTenantSettings(formData),
    initialState,
  );
  const [settings, setSettings] = useState<Record<string, unknown> | null>(null);
  const [loading, setLoading] = useState(true);
  const [name, setName] = useState("");
  const [businessType, setBusinessType] = useState("");
  const [phone, setPhone] = useState("");
  const [gstin, setGstin] = useState("");
  const [address, setAddress] = useState("");
  const [bankDetails, setBankDetails] = useState("");
  const [upiId, setUpiId] = useState("");
  const [invoicePrefix, setInvoicePrefix] = useState("INV");
  const [twoFactorEnabled, setTwoFactorEnabled] = useState(false);
  const [twoFaLoading, setTwoFaLoading] = useState(true);
  const locale = useAppStore((s) => s.locale);

  const loadTwoFa = async () => {
    try {
      const res = await fetch("/api/2fa/status");
      const data = await res.json();
      setTwoFactorEnabled(data.enabled ?? false);
    } catch {
      // ignored
    } finally {
      setTwoFaLoading(false);
    }
  };

  const handleDisable2fa = async () => {
    try {
      const res = await fetch("/api/2fa/disable", { method: "POST" });
      const data = await res.json();
      if (!res.ok) {
        alert(data.error || "Failed to disable 2FA");
      } else {
        setTwoFactorEnabled(false);
      }
    } catch {
      alert("Failed to disable 2FA");
    }
  };

  const load = async () => {
    try {
      const res = await fetch("/api/settings");
      const data = await res.json();
      setSettings(data);
      setName(data.name || "");
      setBusinessType(data.businessType || "");
      setPhone(data.phone || "");
      setGstin(data.gstin || "");
      setAddress(data.address || "");
      setBankDetails(data.bankDetails || "");
      setUpiId(data.upiId || "");
      setInvoicePrefix(data.invoicePrefix || "INV");
    } catch {
      // ignored
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    load();
    loadTwoFa();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return (
    <AppShell>
      <div className="max-w-2xl">
        <div className="mb-6">
          <h1 className="text-2xl font-semibold text-foreground">Settings</h1>
          <p className="text-sm text-foreground/70">Tenant profile, GST, banking and invoice theme</p>
        </div>

        {state?.error && (
          <div className="rounded-md bg-red-50 p-3 text-sm text-red-700 border border-red-100 mb-4">{state.error}</div>
        )}
        {state?.ok && (
          <div className="rounded-md bg-green-50 p-3 text-sm text-green-700 border border-green-100 mb-4">
            Settings saved.
          </div>
        )}

        <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Tenant profile</h2>
          <form action={formAction} className="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Business name</label>
              <input
                name="name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Business type</label>
              <input
                name="businessType"
                value={businessType}
                onChange={(e) => setBusinessType(e.target.value)}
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
              <label className="block text-sm font-medium text-foreground mb-1">GSTIN</label>
              <input
                name="gstin"
                value={gstin}
                onChange={(e) => setGstin(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div className="col-span-4">
              <label className="block text-sm font-medium text-foreground mb-1">Address</label>
              <input
                name="address"
                value={address}
                onChange={(e) => setAddress(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div className="col-span-4">
              <label className="block text-sm font-medium text-foreground mb-1">Bank details</label>
              <input
                name="bankDetails"
                value={bankDetails}
                onChange={(e) => setBankDetails(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">UPI ID</label>
              <input
                name="upiId"
                value={upiId}
                onChange={(e) => setUpiId(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Invoice prefix</label>
              <input
                name="invoicePrefix"
                value={invoicePrefix}
                onChange={(e) => setInvoicePrefix(e.target.value)}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div className="col-span-4 sm:col-span-2 pt-10">
              <button
                type="submit"
                disabled={isPending}
                className="rounded bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
              >
                {isPending ? "Saving..." : "Save settings"}
              </button>
            </div>
          </form>
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider mb-4">Plan & status</h2>
          {loading ? (
            <span className="text-xs text-zinc-500">Loading...</span>
          ) : settings ? (
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
              <div>
                <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Plan</p>
                <p className="font-medium">{String(settings.plan ?? "—")}</p>
              </div>
              <div>
                <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Status</p>
                <p className={`font-medium ${settings.isActive ? "text-green-600" : "text-red-600"}`}>
                  {settings.isActive ? "Active" : "Inactive"}
                </p>
              </div>
              <div>
                <p className="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Trial ends</p>
                <p className="font-medium">{settings.trialEndsAt ? new Date(settings.trialEndsAt as string | number | Date).toLocaleDateString("en-IN") : "—"}</p>
              </div>
            </div>
          ) : (
            <span className="text-xs text-zinc-500">—</span>
          )}
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider mb-4">Navigation</h2>
          <p className="text-sm text-zinc-600 mb-3">Use the sidebar to switch between Dashboard, Invoices, Customers, Items, Payments, Credit Notes, Settings and Audit Log.</p>
          <Link
            href="/audit"
            className="text-sm font-medium text-blue-600 hover:text-blue-700 focus:underline"
          >
            View audit log →
          </Link>
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider mb-4">
            {t(locale, "twoFactorAuth")}
          </h2>
          {twoFaLoading ? (
            <span className="text-xs text-zinc-500">Loading...</span>
          ) : twoFactorEnabled ? (
            <>
              <p className="text-sm text-foreground/70 mb-3">Two-factor authentication is active.</p>
              <button
                onClick={handleDisable2fa}
                className="rounded bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500"
              >
                Disable 2FA
              </button>
            </>
          ) : (
            <>
              <p className="text-sm text-foreground/70 mb-3">Secure your account with a one-time code from your authenticator app.</p>
              <Link
                href="/2fa/setup"
                className="rounded bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 focus:underline"
              >
                Enable 2FA
              </Link>
            </>
          )}
        </div>
      </div>
    </AppShell>
  );
}