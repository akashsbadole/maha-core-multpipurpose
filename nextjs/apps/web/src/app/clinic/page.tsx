"use client";

import { useActionState, useState, useEffect } from "react";
import Link from "next/link";
import { createPatient, createAppointment, createVisit } from "./actions";
import { AppShell } from "@/components/app-shell";

type FormState = { ok?: boolean; error?: string; fieldErrors?: Record<string, string[] | undefined> };
const initialState: FormState = { error: undefined, fieldErrors: undefined };

export default function ClinicPage() {
  const [patientState, patientFormAction, patientPending] = useActionState(
    (createPatient as unknown as (prev: FormState | null, fd: FormData) => Promise<FormState>),
    initialState,
  );
  const [apptState, apptFormAction, apptPending] = useActionState(
    (createAppointment as unknown as (prev: FormState | null, fd: FormData) => Promise<FormState>),
    initialState,
  );
  const [visitState, visitFormAction, visitPending] = useActionState(
    (createVisit as unknown as (prev: FormState | null, fd: FormData) => Promise<FormState>),
    initialState,
  );

  const [data, setData] = useState<{ patients: Array<{ id: number; name: string; phone: string | null; age: number | null; gender: string | null }>; appointments: Array<{ id: number; patient: { id: number; name: string } | null; tokenNumber: number; status: string; appointmentDate: string }> } | null>(null);
  const [loading, setLoading] = useState(true);
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [age, setAge] = useState("");
  const [gender, setGender] = useState("");
  const [address, setAddress] = useState("");
  const [patientId, setPatientId] = useState("");
  const [appointmentDate, setAppointmentDate] = useState("");
  const [status, setStatus] = useState("pending");
  const [visitPatientId, setVisitPatientId] = useState("");
  const [visitAppointmentId, setVisitAppointmentId] = useState("");
  const [diagnosis, setDiagnosis] = useState("");
  const [prescription, setPrescription] = useState("");
  const [notes, setNotes] = useState("");
  const [fee, setFee] = useState("");

  const load = async () => {
    try {
      const res = await fetch("/api/clinic");
      const d = await res.json();
      setData(d);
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

  const today = new Date().toISOString().slice(0, 16);

  return (
    <AppShell>
      <div className="max-w-4xl">
        <div className="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
          <div>
            <h1 className="text-2xl font-semibold text-foreground">Clinic</h1>
            <p className="text-sm text-foreground/70">Patients, appointments, tokens, visits</p>
          </div>
          <Link
            href="/clinic"
            className="text-sm font-medium text-indigo-600 hover:text-indigo-700 focus:underline"
          >
            Refresh
          </Link>
        </div>

        <div className="rounded border border-zinc-200 bg-white shadow-sm">
          <div className="px-4 py-3 border-b border-zinc-200 flex justify-between items-center">
            <h2 className="text-sm font-semibold text-foreground">Todays token queue</h2>
            <span className="text-xs text-zinc-500">{data?.appointments.length ?? 0} appointments</span>
          </div>
          <div className="overflow-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-zinc-500">
                  <th className="px-4 py-3 text-left">Token</th>
                  <th className="px-4 py-3 text-left">Patient</th>
                  <th className="px-4 py-3 text-left">Status</th>
                  <th className="px-4 py-3 text-left">Appointment</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100">
                {loading || !data?.appointments?.length ? (
                  <tr>
                    <td colSpan={5} className="px-4 py-8 text-center text-zinc-500">
                      {loading ? "Loading..." : "No appointments yet."}
                    </td>
                  </tr>
                ) : (
                  data.appointments.map((a) => (
                    <tr key={a.id} className="hover:bg-zinc-50/50">
                      <td className="px-4 py-3 font-medium">{a.tokenNumber}</td>
                      <td className="px-4 py-3">{a.patient?.name || "—"}</td>
                      <td className="px-4 py-3">
                        <span className={`inline-flex items-center rounded-full border px-2 py-1 text-xs font-semibold ${a.status === "completed" ? "border-green-200 text-green-700" : a.status === "cancelled" ? "border-indigo-200 text-indigo-600" : "border-indigo-200 text-indigo-600"}`}>
                          {a.status}
                        </span>
                      </td>
                      <td className="px-4 py-3">{a.appointmentDate ? new Date(a.appointmentDate).toLocaleString("en-IN") : "—"}</td>
                      <td className="px-4 py-3 text-right">
                        <button
                          type="button"
                          disabled={a.status === "completed" || visitPending}
                          onClick={() => {
                            setVisitPatientId(String(a.patient?.id ?? ""));
                            setVisitAppointmentId(String(a.id));
                            setStatus("pending");
                          }}
                          className="rounded border border-zinc-300 bg-background px-2 py-1 text-sm disabled:opacity-50 hover:bg-zinc-100 focus:outline-none"
                        >
                          Mark visit
                        </button>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
            <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Add patient</h2>
            {patientState?.error && (
              <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{patientState.error}</div>
            )}
            {patientState?.fieldErrors && (
              <ul className="text-sm text-indigo-600 list-disc list-inside space-y-1">
                {Object.entries(patientState.fieldErrors).map(([field, messages]) => (
                  <li key={field}>{field}: {Array.isArray(messages) ? messages.join(", ") : messages}</li>
                ))}
              </ul>
            )}
            <form action={patientFormAction} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Name</label>
                <input name="name" value={name} onChange={(e) => setName(e.target.value)} required className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Phone</label>
                <input name="phone" type="tel" value={phone} onChange={(e) => setPhone(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Age</label>
                <input name="age" type="number" value={age} onChange={(e) => setAge(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Gender</label>
                <input name="gender" value={gender} onChange={(e) => setGender(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Address</label>
                <input name="address" value={address} onChange={(e) => setAddress(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <button type="submit" disabled={patientPending || !name} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {patientPending ? "Adding..." : "Add patient"}
              </button>
            </form>
          </div>

          <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
            <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Book appointment</h2>
            {apptState?.error && (
              <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{apptState.error}</div>
            )}
            {apptState?.ok && (
              <div className="rounded-md bg-green-50 p-3 text-sm text-green-700 border border-green-100">
                Appointment booked.
              </div>
            )}
            <form action={apptFormAction} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Patient</label>
                <select name="patientId" value={patientId} onChange={(e) => setPatientId(e.target.value)} required className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  <option value="">Select patient</option>
                  {data?.patients.map((p) => (
                    <option key={p.id} value={String(p.id)}>{p.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Date & time</label>
                <input name="appointmentDate" type="datetime-local" value={appointmentDate} onChange={(e) => setAppointmentDate(e.target.value)} defaultValue={today} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Status</label>
                <select name="status" value={status} onChange={(e) => setStatus(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  <option value="pending">Pending</option>
                  <option value="completed">Completed</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </div>
              <button type="submit" disabled={apptPending || !patientId} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {apptPending ? "Booking..." : "Book appointment"}
              </button>
            </form>
          </div>

          <div className="rounded border border-zinc-200 bg-white shadow-sm p-6 sm:p-8 space-y-5">
            <h2 className="text-sm font-semibold text-foreground uppercase tracking-wider">Record visit</h2>
            {visitState?.error && (
              <div className="rounded-md bg-indigo-50 p-3 text-sm text-indigo-700 border border-indigo-100">{visitState.error}</div>
            )}
            {visitState?.ok && (
              <div className="rounded-md bg-green-50 p-3 text-sm text-green-700 border border-green-100">
                Visit recorded.
              </div>
            )}
            <form action={visitFormAction} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Patient</label>
                <select name="patientId" value={visitPatientId} onChange={(e) => setVisitPatientId(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  <option value="">Select patient</option>
                  {data?.patients.map((p) => (
                    <option key={p.id} value={String(p.id)}>{p.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Appointment (optional)</label>
                <select name="appointmentId" value={visitAppointmentId} onChange={(e) => setVisitAppointmentId(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                  <option value="">Select appointment</option>
                  {data?.appointments.filter((a) => a.status !== "completed").map((a) => (
                    <option key={a.id} value={String(a.id)}>Token {a.tokenNumber} · {a.patient?.name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Diagnosis</label>
                <input name="diagnosis" value={diagnosis} onChange={(e) => setDiagnosis(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Prescription</label>
                <input name="prescription" value={prescription} onChange={(e) => setPrescription(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Notes</label>
                <textarea name="notes" value={notes} onChange={(e) => setNotes(e.target.value)} rows={2} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <div>
                <label className="block text-sm font-medium text-foreground mb-1">Fee (₹)</label>
                <input name="fee" type="number" step="0.01" value={fee} onChange={(e) => setFee(e.target.value)} className="w-full rounded border border-zinc-300 bg-background px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
              </div>
              <button type="submit" disabled={visitPending} className="rounded bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-70 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {visitPending ? "Recording..." : "Record visit"}
              </button>
            </form>
          </div>
        </div>

        <p className="text-xs text-zinc-500 text-center mt-6">
          Clinic module template: patients, token-based appointments, visits with diagnosis/prescription/fee.
        </p>
      </div>
    </AppShell>
  );
}
