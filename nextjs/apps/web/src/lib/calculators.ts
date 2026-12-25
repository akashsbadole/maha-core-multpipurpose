export function emi(principal: number, annualRate: number, months: number): { emi: number; total: number; interest: number } {
  const r = annualRate / 12 / 100;
  if (r === 0) {
    const emi = principal / months;
    return { emi, total: principal, interest: 0 };
  }
  const emi = (principal * r * Math.pow(1 + r, months)) / (Math.pow(1 + r, months) - 1);
  const total = emi * months;
  return { emi, total, interest: total - principal };
}

export function gst(amount: number, rate: number, inclusive: boolean): { taxable: number; tax: number; total: number } {
  if (inclusive) {
    const tax = (amount * rate) / (100 + rate);
    const taxable = amount - tax;
    return { taxable, tax, total: amount };
  }
  const taxable = amount;
  const tax = (amount * rate) / 100;
  return { taxable, tax, total: amount + tax };
}

export function simpleInterest(principal: number, rate: number, years: number): number {
  return (principal * rate * years) / 100;
}

export function compoundAmount(principal: number, annualRate: number, years: number, compounds: number): number {
  return principal * Math.pow(1 + annualRate / 100 / compounds, years * compounds);
}

export function sippMonthly(monthly: number, annualRate: number, years: number): number {
  const r = annualRate / 12 / 100;
  const n = years * 12;
  if (r === 0) return monthly * n;
  return monthly * (Math.pow(1 + r, n) - 1) / r;
}

export function stepUpSip(initialMonthly: number, annualRate: number, years: number, stepUpPercent: number): number {
  const r = annualRate / 12 / 100;
  let total = 0;
  let monthly = initialMonthly;
  for (let year = 0; year < years; year++) {
    for (let m = 0; m < 12; m++) {
      if (r === 0) {
        total += monthly;
      } else {
        total += monthly * (1 + r);
      }
    }
    monthly = monthly * (1 + stepUpPercent / 100);
  }
  return total;
}

export function epfEmployerSalary(salary: number, epfRate: number, eeRate: number): { epf: number; ee: number; pension: number } {
  const epf = (salary * epfRate) / 100;
  const ee = (salary * eeRate) / 100;
  const pension = (salary * 12) / 100;
  return { epf, ee, pension };
}

export function npsContribution(amount: number): number {
  // Typically 80C + 80CCD(1B) limits handled by user; simple contribution calc
  return amount;
}

export function gratuity(lastDrawn: number, years: number, rate: number): number {
  // Gratuity formula under Payment of Gratuity Act
  return (lastDrawn * 15 * years) / 30;
}

export function retirementCorpus(annualIncome: number, rate: number, years: number): number {
  // Future value of annual investment
  const r = rate / 100;
  if (r === 0) return annualIncome * years;
  return annualIncome * (Math.pow(1 + r, years) - 1) / r;
}

export function lumpsum(amount: number, annualRate: number, years: number, compounds: number): number {
  return amount * Math.pow(1 + annualRate / 100 / compounds, years * compounds);
}

export function cagr(start: number, end: number, years: number): number {
  if (start <= 0 || years <= 0) return 0;
  return (Math.pow(end / start, 1 / years) - 1) * 100;
}

export function xirr(cashflows: Array<{ date: Date; amount: number }>): number {
  // Simple bisection-based IRR (annualized)
  const npv = (rate: number) => {
    let sum = 0;
    const t0 = cashflows[0]?.date.getTime() ?? 0;
    cashflows.forEach((cf) => {
      const t = (cf.date.getTime() - t0) / (365 * 24 * 60 * 60 * 1000);
      sum += cf.amount / Math.pow(1 + rate, t);
    });
    return sum;
  };
  let lo = -0.9999;
  let hi = 10;
  for (let i = 0; i < 200; i++) {
    const mid = (lo + hi) / 2;
    if (npv(mid) > 0) lo = mid;
    else hi = mid;
  }
  return (lo + hi) / 2 * 100;
}

export function creditCardRepayment(balance: number, annualRate: number, monthlyPayment: number): { months: number; interest: number } {
  const r = annualRate / 12 / 100;
  let bal = balance;
  let months = 0;
  let interest = 0;
  while (bal > 0 && months < 600) {
    const interestThis = bal * r;
    interest += interestThis;
    bal = bal + interestThis - monthlyPayment;
    if (bal < 0) bal = 0;
    months++;
  }
  return { months, interest };
}

export function loanPrepayment(principal: number, annualRate: number, months: number, prepayAmount: number): { newMonths: number; interestSaved: number } {
  const r = annualRate / 12 / 100;
  const emi = (principal * r * Math.pow(1 + r, months)) / (Math.pow(1 + r, months) - 1);
  const oldTotal = emi * months;
  const newPrincipal = principal - prepayAmount;
  const newMonths = Math.ceil(Math.log(emi / (emi - newPrincipal * r)) / Math.log(1 + r));
  const newTotal = emi * newMonths;
  return { newMonths, interestSaved: oldTotal - newTotal };
}

export function takeHomeSalary(gross: number, incomeTax: number, pf: number): number {
  return gross - incomeTax - pf;
}

export function taxForIncome(income: number, slabBands: Array<{ upTo: number; rate: number }>): number {
  let tax = 0;
  let prev = 0;
  for (const band of slabBands) {
    if (income > prev) {
      const taxable = Math.min(income, band.upTo) - prev;
      if (taxable > 0) tax += taxable * (band.rate / 100);
    }
    prev = band.upTo;
  }
  return tax;
}

export function interestOnLoan(principal: number, annualRate: number, years: number): number {
  const r = annualRate / 100 / 12;
  const n = years * 12;
  const emi = (principal * r * Math.pow(1 + r, n)) / (Math.pow(1 + r, n) - 1);
  return emi * n - principal;
}
