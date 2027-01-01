import assert from "node:assert";
import { describe, it } from "node:test";
import { computeLine, computeInvoiceTotals, formatRupees, paiseToRupees } from "./money.ts";

describe("money", () => {
  it("computes a single line with tax", () => {
    const line = computeLine(2, 10000, 18); // ₹100 each, 18%
    assert.strictEqual(line.taxablePaise, 20000);
    assert.strictEqual(line.taxPaise, 3600);
    assert.strictEqual(line.totalPaise, 23600);
  });

  it("computes invoice totals and formats rupees", () => {
    const totals = computeInvoiceTotals([
      { quantity: 1, ratePaise: 10000, taxRatePercent: 18 },
      { quantity: 2, ratePaise: 5000, taxRatePercent: 5 },
    ]);
    assert.strictEqual(totals.subtotalPaise, 20000);
    assert.strictEqual(totals.taxPaise, 2300);
    assert.strictEqual(totals.totalPaise, 22300);
    assert.strictEqual(formatRupees(22800), "₹228.00");
    assert.strictEqual(paiseToRupees(22800), 228);
  });
});
