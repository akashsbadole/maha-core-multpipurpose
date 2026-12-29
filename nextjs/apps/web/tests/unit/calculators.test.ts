import assert from "node:assert";
import { describe, it } from "node:test";
import {
  emi, gst, simpleInterest, compoundAmount, sippMonthly, stepUpSip,
  epfEmployerSalary, npsContribution, gratuity, retirementCorpus,
  lumpsum, cagr, xirr, creditCardRepayment, loanPrepayment,
  takeHomeSalary, taxForIncome, interestOnLoan,
} from "../../src/lib/calculators.ts";

describe("calculators", () => {
  it("emi computes monthly payment", () => {
    const r = emi(100000, 12, 12);
    assert.ok(r.emi > 0);
    assert.ok(r.total > 100000);
    assert.ok(r.interest > 0);
  });

  it("emi handles zero rate", () => {
    const r = emi(120000, 0, 12);
    assert.strictEqual(r.emi, 10000);
    assert.strictEqual(r.interest, 0);
  });

  it("gst exclusive", () => {
    const r = gst(1000, 18, false);
    assert.strictEqual(r.taxable, 1000);
    assert.strictEqual(r.tax, 180);
    assert.strictEqual(r.total, 1180);
  });

  it("gst inclusive", () => {
    const r = gst(1180, 18, true);
    assert.strictEqual(r.total, 1180);
    assert.ok(Math.abs(r.tax - 180) < 1);
  });

  it("simpleInterest", () => {
    assert.strictEqual(simpleInterest(10000, 10, 2), 2000);
  });

  it("compoundAmount", () => {
    const r = compoundAmount(10000, 10, 1, 1);
    assert.ok(Math.abs(r - 11000) < 0.01);
  });

  it("sippMonthly", () => {
    assert.ok(sippMonthly(1000, 12, 1) > 0);
    assert.strictEqual(sippMonthly(1000, 0, 1), 12000);
  });

  it("stepUpSip", () => {
    assert.ok(stepUpSip(1000, 12, 1, 10) > 0);
  });

  it("epfEmployerSalary", () => {
    const r = epfEmployerSalary(50000, 12, 12);
    assert.strictEqual(r.epf, 6000);
    assert.strictEqual(r.ee, 6000);
    assert.strictEqual(r.pension, 6000);
  });

  it("npsContribution identity", () => {
    assert.strictEqual(npsContribution(5000), 5000);
  });

  it("gratuity", () => {
    assert.strictEqual(gratuity(50000, 5, 15), 125000);
  });

  it("retirementCorpus", () => {
    assert.ok(retirementCorpus(100000, 8, 10) > 0);
    assert.strictEqual(retirementCorpus(100000, 0, 5), 500000);
  });

  it("lumpsum", () => {
    const r = lumpsum(10000, 10, 1, 1);
    assert.ok(Math.abs(r - 11000) < 0.01);
  });

  it("cagr", () => {
    assert.ok(Math.abs(cagr(100, 121, 2) - 10) < 0.01);
    assert.strictEqual(cagr(0, 100, 2), 0);
    assert.strictEqual(cagr(100, 200, 0), 0);
  });

  it("xirr returns annualized rate", () => {
    const r = xirr([
      { date: new Date("2024-01-01"), amount: -10000 },
      { date: new Date("2025-01-01"), amount: 11000 },
    ]);
    assert.ok(typeof r === "number");
  });

  it("creditCardRepayment", () => {
    const r = creditCardRepayment(10000, 24, 1000);
    assert.ok(r.months > 0);
    assert.ok(r.interest >= 0);
  });

  it("loanPrepayment", () => {
    const r = loanPrepayment(100000, 12, 12, 10000);
    assert.ok(r.newMonths >= 0);
    assert.ok(r.interestSaved >= 0);
  });

  it("takeHomeSalary", () => {
    assert.strictEqual(takeHomeSalary(100000, 10000, 5000), 85000);
  });

  it("taxForIncome slab", () => {
    const slabs = [
      { upTo: 300000, rate: 0 },
      { upTo: 600000, rate: 5 },
      { upTo: 900000, rate: 10 },
    ];
    const tax = taxForIncome(500000, slabs);
    assert.ok(tax > 0);
    assert.strictEqual(taxForIncome(0, slabs), 0);
  });

  it("interestOnLoan", () => {
    const r = interestOnLoan(100000, 12, 1);
    assert.ok(r > 0);
  });
});
