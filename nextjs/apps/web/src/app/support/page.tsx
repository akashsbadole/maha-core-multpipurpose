"use client";

import { useActionState, useState, useEffect } from "react";
import { createTicket } from "./actions";
import { AppShell } from "@/components/app-shell";

type FormState = {
  ok?: boolean;
  error?: string;
  fieldErrors?: Record<string, string[] | undefined>;
};

const initialState: FormState = { error: undefined, fieldErrors: undefined };

export default function SupportPage() {
  const [state, formAction, isPending] = useActionState(
    async (_prev: FormState | null, formData: FormData) => createTicket(formData),
    initialState,
  );
  const [tickets, setTickets] = useState<Array<{ id: number; subject: string; priority: string; status: string; createdAt: string; replies: { id: number }[] }>>([]);
  const [loading, setLoading] = useState(true);
  const [subject, setSubject] = useState("");
  const [body, setBody] = useState("");
  const [priority, setPriority] = useState("normal");

  const load = async () => {
    try {
      const res = await fetch("/api/support");
      const data = await res.json();
      setTickets(data);
    } catch {
      // ignored
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect
    load();
  }, []);

  return (
    <AppShell>
      <div className="max-w-4xl">
        <div className="mb-6">
          <h1 className="text-2xl font-semibold text-foreground">Support</h1>
          <p className="text-sm text-foreground/70">Open tickets and replies</p>
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Tickets</h2>
            {loading ? (
              <span className="text-xs text-zinc-500">Loading...</span>
            ) : (
              <span className="text-xs text-zinc-500">{tickets.length} tickets</span>
            )}
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Subject</th>
                  <th className="px-4 py-3 text-left">Priority</th>
                  <th className="px-4 py-3 text-left">Status</th>
                  <th className="px-4 py-3 text-left">Replies</th>
                  <th className="px-4 py-3 text-left">Created</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || tickets.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No tickets yet."}
                    </td>
                  </tr>
                ) : (
                  tickets.map((t) => (
                    <tr key={t.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3 font-medium">{t.subject}</td>
                      <td className="px-4 py-3">
                        <span className="inline-flex items-center rounded-full border border-zinc-200 px-2 py-1 text-xs font-semibold text-zinc-600">
                          {t.priority}
                        </span>
                      </td>
                      <td className="px-4 py-3">
                        <span className={`inline-flex items-center rounded-full border px-2 py-1 text-xs font-semibold ${t.status === "closed" ? "border-zinc-200 text-zinc-500" : "border-green-200 text-green-700"}`}>
                          {t.status}
                        </span>
                      </td>
                      <td className="px-4 py-3">{t.replies?.length ?? 0}</td>
                      <td className="px-4 py-3">{new Date(t.createdAt).toLocaleDateString("en-IN")}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mt-6 rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
          <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Open a ticket</h2>
          {state?.error && (
            <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{state.error}</div>
          )}
          {state?.fieldErrors && (
            <ul className="text-sm text-indigo-600 list-disc list-inside space-y-1">
              {Object.entries(state.fieldErrors).map(([field, messages]) => (
                <li key={field}>
                  {field}: {Array.isArray(messages) ? messages.join(", ") : messages}
                </li>
              ))}
            </ul>
          )}
          <form action={formAction} className="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div className="col-span-4 sm:col-span-2">
              <label className="block text-sm font-medium text-foreground mb-1">Subject</label>
              <input
                name="subject"
                value={subject}
                onChange={(e) => setSubject(e.target.value)}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-foreground mb-1">Priority</label>
              <select
                name="priority"
                value={priority}
                onChange={(e) => setPriority(e.target.value)}
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              >
                <option value="low">Low</option>
                <option value="normal">Normal</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
              </select>
            </div>
            <div className="col-span-4">
              <label className="block text-sm font-medium text-foreground mb-1">Description</label>
              <textarea
                name="body"
                value={body}
                onChange={(e) => setBody(e.target.value)}
                rows={3}
                required
                className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
            </div>
            <button
              type="submit"
              disabled={isPending || !subject || !body}
              className="col-span-4 sm:col-span-2 rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
              {isPending ? "Submitting..." : "Submit ticket"}
            </button>
          </form>
        </div>
      </div>
    </AppShell>
  );
}
