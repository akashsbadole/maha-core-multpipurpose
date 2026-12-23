import { prisma } from "@/lib/prisma";
import { notFound } from "next/navigation";
import { AppShell } from "@/components/app-shell";

export default async function CataloguePage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const tenant = await prisma.tenant.findUnique({ where: { slug }, include: { items: true } });
  if (!tenant || !tenant.catalogPublished) notFound();

  return (
    <AppShell>
      <div className="p-6 max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold mb-2">{tenant.name} — Catalogue</h1>
        <p className="text-sm text-gray-500 mb-4">Published items</p>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {tenant.items.map((item) => (
            <div key={item.id} className="border rounded p-4">
              <h3 className="font-semibold">{item.name}</h3>
              <p className="text-sm text-gray-500">₹{(item.defaultRatePaise / 100).toFixed(2)}</p>
              {item.hsnSac && <p className="text-xs text-gray-400">HSN: {item.hsnSac}</p>}
            </div>
          ))}
          {tenant.items.length === 0 && <p className="text-gray-500">No items published.</p>}
        </div>
      </div>
    </AppShell>
  );
}
