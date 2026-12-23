import { NextRequest, NextResponse } from "next/server";
import { getServerSession } from "next-auth";
import { authOptions } from "@/app/api/auth/[...nextauth]/route";
import { prisma } from "@/lib/prisma";

export async function POST(
  request: NextRequest,
  { params }: { params: Promise<{ entity: string }> },
) {
  const session = await getServerSession(authOptions);
  const user = (session?.user as { id?: number; tenantId?: number } | undefined);
  const tenantId = user?.tenantId;
  if (!tenantId) {
    return NextResponse.json({ error: "Not authenticated" }, { status: 403 });
  }

  const { entity } = await params;
  const body = await request.json();
  const rows: Record<string, string>[] = body.rows || [];

  if (!Array.isArray(rows) || rows.length === 0) {
    return NextResponse.json({ error: "No rows provided" }, { status: 400 });
  }

  // Create a migration job
  const job = await prisma.migrationJob.create({
    data: {
      tenantId,
      entityType: entity,
      status: "running",
      totalRows: rows.length,
      startedAt: new Date(),
    },
  });

  let processed = 0;
  let errors = 0;

  try {
    if (entity === "parties") {
      for (const row of rows) {
        try {
          await prisma.party.create({
            data: {
              tenantId,
              name: row.name || row.Name || "",
              phone: row.phone || row.Phone || null,
              email: row.email || row.Email || null,
              address: row.address || row.Address || null,
              gstin: row.gstin || row.GSTIN || row.gst || null,
              openingBalancePaise: Math.round(Number(row.openingBalance || row.opening_balance || 0) * 100),
            },
          });
          processed++;
        } catch (e) {
          errors++;
          await prisma.migrationLog.create({
            data: {
              jobId: job.id,
              rowNumber: processed + errors,
              level: "error",
              message: `Failed to import party: ${(e as Error).message}`,
            },
          });
        }
      }
    } else if (entity === "items") {
      for (const row of rows) {
        try {
          await prisma.item.create({
            data: {
              tenantId,
              name: row.name || row.Name || "",
              hsnSac: row.hsnSac || row.hsn_sac || row.hsn || null,
              unit: row.unit || row.Unit || "pcs",
              defaultRatePaise: Math.round(Number(row.rate || row.defaultRate || row.price || 0) * 100),
              defaultTaxRatePercent: Number(row.taxRate || row.tax_rate || 0),
            },
          });
          processed++;
        } catch (e) {
          errors++;
          await prisma.migrationLog.create({
            data: {
              jobId: job.id,
              rowNumber: processed + errors,
              level: "error",
              message: `Failed to import item: ${(e as Error).message}`,
            },
          });
        }
      }
    } else {
      return NextResponse.json({ error: `Unknown entity type: ${entity}` }, { status: 400 });
    }

    await prisma.migrationJob.update({
      where: { id: job.id },
      data: {
        status: "completed",
        processedRows: processed,
        errorRows: errors,
        completedAt: new Date(),
      },
    });

    return NextResponse.json({
      jobId: job.id,
      totalRows: rows.length,
      processedRows: processed,
      errorRows: errors,
      status: "completed",
    });
  } catch (e) {
    await prisma.migrationJob.update({
      where: { id: job.id },
      data: {
        status: "failed",
        processedRows: processed,
        errorRows: errors,
        completedAt: new Date(),
      },
    });

    await prisma.migrationLog.create({
      data: {
        jobId: job.id,
        level: "error",
        message: `Migration failed: ${(e as Error).message}`,
      },
    });

    return NextResponse.json({ error: (e as Error).message }, { status: 500 });
  }
}
