-- RedefineTables
PRAGMA defer_foreign_keys=ON;
PRAGMA foreign_keys=OFF;
CREATE TABLE "new_TailorOrder" (
    "id" INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
    "tenantId" INTEGER NOT NULL,
    "customerId" INTEGER NOT NULL,
    "description" TEXT NOT NULL,
    "quantity" INTEGER NOT NULL DEFAULT 1,
    "pieceRatePaise" INTEGER NOT NULL DEFAULT 0,
    "status" TEXT NOT NULL DEFAULT 'pending',
    "totalPaise" INTEGER NOT NULL DEFAULT 0,
    "dueDate" DATETIME,
    "createdAt" DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" DATETIME NOT NULL,
    CONSTRAINT "TailorOrder_tenantId_fkey" FOREIGN KEY ("tenantId") REFERENCES "Tenant" ("id") ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT "TailorOrder_customerId_fkey" FOREIGN KEY ("customerId") REFERENCES "TailorCustomer" ("id") ON DELETE CASCADE ON UPDATE CASCADE
);
INSERT INTO "new_TailorOrder" ("createdAt", "customerId", "description", "dueDate", "id", "status", "tenantId", "totalPaise", "updatedAt") SELECT "createdAt", "customerId", "description", "dueDate", "id", "status", "tenantId", "totalPaise", "updatedAt" FROM "TailorOrder";
DROP TABLE "TailorOrder";
ALTER TABLE "new_TailorOrder" RENAME TO "TailorOrder";
CREATE INDEX "TailorOrder_tenantId_status_idx" ON "TailorOrder"("tenantId", "status");
PRAGMA foreign_keys=ON;
PRAGMA defer_foreign_keys=OFF;
