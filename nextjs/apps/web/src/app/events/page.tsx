import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createEvent } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function EventsPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const events = await prisma.event.findMany({ where: { tenantId }, orderBy: { date: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Events</h1>
        <form action={createEvent} className="grid grid-cols-1 md:grid-cols-4 gap-2 mb-6 border p-4 rounded max-w-md">
          <input name="title" placeholder="Event Title" className="border rounded p-2" required />
          <input type="datetime-local" name="date" className="border rounded p-2" required />
          <input name="location" placeholder="Location" className="border rounded p-2" />
          <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Event</button>
        </form>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Events ({events.length})</h2>
          <ul className="text-sm space-y-1">
            {events.map((e) => (
              <li key={e.id}>{e.title} · {e.date.toLocaleDateString()} {e.location && `· ${e.location}`}</li>
            ))}
            {events.length === 0 && <li className="text-gray-500">No events.</li>}
          </ul>
        </div>
      </div>
    </AppShell>
  );
}
