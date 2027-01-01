import { prisma } from "@/lib/prisma";

export async function logAudit({
  tenantId,
  userId,
  action,
  entityType,
  entityId,
  metadata,
}: {
  tenantId?: number | null;
  userId?: number | null;
  action: string;
  entityType: string;
  entityId?: number | null;
  metadata?: Record<string, unknown> | null;
}) {
  await prisma.auditLog.create({
    data: {
      tenantId: tenantId ?? null,
      userId: userId ?? null,
      action,
      entityType,
      entityId: entityId ?? null,
      metadata: metadata ? JSON.stringify(metadata) : null,
    },
  });
}
