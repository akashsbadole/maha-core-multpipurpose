import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createDrivingStudent, createDrivingLesson } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function DrivingSchoolPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const students = await prisma.drivingStudent.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const lessons = await prisma.drivingLesson.findMany({ where: { tenantId }, orderBy: { scheduledAt: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Driving School</h1>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 border p-4 rounded max-w-md">
          <form action={createDrivingStudent}>
            <input name="name" placeholder="Student" className="border rounded p-2" required />
            <input name="phone" placeholder="Phone" className="border rounded p-2" />
            <input name="licenseNo" placeholder="License No" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Student</button>
          </form>
          <form action={createDrivingLesson}>
            <select name="studentId" className="border rounded p-2" required>
              <option value="">Student</option>
              {students.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </select>
            <input type="datetime-local" name="scheduledAt" className="border rounded p-2" required />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Schedule Lesson</button>
          </form>
        </div>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Lessons ({lessons.length})</h2>
          <ul className="text-sm space-y-1">{lessons.map((l) => <li key={l.id}>{l.scheduledAt.toLocaleString()} · {l.status}</li>)}</ul>
        </div>
      </div>
    </AppShell>
  );
}
