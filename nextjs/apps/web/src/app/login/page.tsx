"use client";

import { useState } from "react";
import { signIn } from "next-auth/react";
import { useRouter } from "next/navigation";

export default function LoginPage() {
  const router = useRouter();
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  const handleSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(undefined);
    setPending(true);
    const form = event.currentTarget as HTMLFormElement;
    const formData = new FormData(form);
    const phone = formData.get("phone") as string;
    const password = formData.get("password") as string;

    try {
      const result = await signIn("credentials", {
        phone,
        password,
        redirect: false,
      });
      if (result?.error) {
        setError("Invalid phone or password");
        return;
      }
      if (result?.ok) {
        router.push("/dashboard");
        return;
      }
      setError("Invalid phone or password");
    } catch {
      setError("Invalid phone or password");
    } finally {
      setPending(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-zinc-50 p-4 sm:p-10">
      <div className="w-full max-w-md bg-white rounded-xl shadow-sm p-6 sm:p-8 border border-zinc-200">
        <h2 className="text-xl font-semibold text-foreground mb-6">Sign in</h2>
        {error && (
          <div className="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700 border border-red-100">
            {error}
          </div>
        )}
        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-foreground mb-1">Phone</label>
            <input
              name="phone"
              type="tel"
              required
              autoComplete="tel"
              className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-foreground mb-1">Password</label>
            <input
              name="password"
              type="password"
              required
              autoComplete="current-password"
              className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>
          <button
            type="submit"
            disabled={pending}
            className="w-full rounded bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            {pending ? "Signing in..." : "Sign in"}
          </button>
          <p className="text-xs text-zinc-500 text-center mt-4">
            Demo: phone 919000000101 · password RetailOwner@123
          </p>
        </form>
      </div>
    </div>
  );
}
