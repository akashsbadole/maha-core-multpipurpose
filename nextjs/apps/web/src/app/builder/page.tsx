import { prisma } from "@/lib/prisma";
import { requireSession } from "@/lib/auth";
import { createProject, createMaterial } from "./actions";
import { AppShell } from "@/components/app-shell";

export default async function BuilderPage() {
  const session = await requireSession();
  if (!session.tenant?.id) return <div>Please log in.</div>;
  const tenantId = session.tenant.id;

  const projects = await prisma.project.findMany({ where: { tenantId }, orderBy: { name: "asc" } });

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-4">Builder</h1>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 border p-4 rounded max-w-md">
          <form action={createProject}>
            <input name="name" placeholder="Project Name" className="border rounded p-2" required />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Project</button>
          </form>
          <form action={createMaterial}>
            <select name="projectId" className="border rounded p-2" required>
              <option value="">Project</option>
              {projects.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
            </select>
            <input name="name" placeholder="Material" className="border rounded p-2" required />
            <input type="number" step="0.01" name="rate" placeholder="Rate" className="border rounded p-2" />
            <button className="bg-indigo-600 text-white px-4 py-2 rounded">Add Material</button>
          </form>
        </div>
        <div className="border rounded p-4">
          <h2 className="font-semibold mb-2">Projects ({projects.length})</h2>
          <ul className="text-sm space-y-1">{projects.map((p) => <li key={p.id}>{p.name}</li>)}</ul>
        </div>
      </div>
    </AppShell>
  );
}
