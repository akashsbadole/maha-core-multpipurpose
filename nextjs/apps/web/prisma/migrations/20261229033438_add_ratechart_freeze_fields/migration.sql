-- AlterTable
ALTER TABLE "GymSubscription" ADD COLUMN "freezeEnd" DATETIME;
ALTER TABLE "GymSubscription" ADD COLUMN "freezeStart" DATETIME;

-- CreateTable
CREATE TABLE "RateChart" (
    "id" INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
    "tenantId" INTEGER NOT NULL,
    "effectiveFrom" DATETIME NOT NULL,
    "effectiveTo" DATETIME,
    "ratePerLiterPaise" INTEGER NOT NULL,
    "fatPercent" DECIMAL,
    "snfPercent" DECIMAL,
    "createdAt" DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT "RateChart_tenantId_fkey" FOREIGN KEY ("tenantId") REFERENCES "Tenant" ("id") ON DELETE CASCADE ON UPDATE CASCADE
);

-- CreateIndex
CREATE INDEX "RateChart_tenantId_effectiveFrom_idx" ON "RateChart"("tenantId", "effectiveFrom");
