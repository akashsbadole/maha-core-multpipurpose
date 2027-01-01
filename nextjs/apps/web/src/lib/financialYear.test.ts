import assert from "node:assert";
import { describe, it } from "node:test";
import { financialYearFor } from "./financialYear.ts";

describe("financialYearFor", () => {
  it("maps April-December to FY starting that year", () => {
    assert.strictEqual(financialYearFor(new Date(Date.UTC(2026, 3, 1))), "2026-27");
    assert.strictEqual(financialYearFor(new Date(Date.UTC(2026, 11, 31))), "2026-27");
  });

  it("maps January-March to previous FY", () => {
    assert.strictEqual(financialYearFor(new Date(Date.UTC(2027, 0, 15))), "2026-27");
    assert.strictEqual(financialYearFor(new Date(Date.UTC(2027, 2, 31))), "2026-27");
  });
});
