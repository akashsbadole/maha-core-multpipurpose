import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createStudent, createCourse } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function CoachingPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const students = await prisma.student.findMany({ where: { tenantId }, orderBy: { name: "asc" } });
  const courses = await prisma.course.findMany({ where: { tenantId }, orderBy: { name: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Coaching</h1>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
          <form action={createStudent} className="border p-4 rounded space-y-2">
            <h2 className="font-semibold">Add Student</h2>
            <input name="name" placeholder="Name" className="border rounded p-2 w-full" required />
            <input name="phone" placeholder="Phone" className="border rounded p-2 w-full" />
            <input name="email" placeholder="Email" className="border rounded p-2 w-full" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add</button>
          </form>

          <form action={createCourse} className="border p-4 rounded space-y-2">
            <h2 className="font-semibold">Add Course</h2>
            <input name="name" placeholder="Name" className="border rounded p-2 w-full" required />
            <input name="description" placeholder="Description" className="border rounded p-2 w-full" />
            <input type="number" step="0.01" name="fee" placeholder="Fee" className="border rounded p-2 w-full" />
            <input type="number" name="duration" placeholder="Months" className="border rounded p-2 w-full" defaultValue={1} />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add</button>
          </form>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Students ({students.length})</h2>
            <ul className="text-sm space-y-1">
              {students.map((s) => <li key={s.id}>{s.name} {s.phone && `· ${s.phone}`}</li>)}
            </ul>
          </div>
          <div className="border rounded p-4">
            <h2 className="font-semibold mb-2">Courses ({courses.length})</h2>
            <ul className="text-sm space-y-1">
              {courses.map((c) => <li key={c.id}>{c.name} · ₹{(c.feePaise/100).toFixed(2)} · {c.durationMonths}mo</li>)}
            </ul>
          </div>
        </div>
      </div>
    </AppShell>
  );
}
