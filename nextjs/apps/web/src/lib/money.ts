export function paiseToRupees(paise: number): number {
  return Math.round(paise) / 100;
}

export function formatRupees(paise: number): string {
  return new Intl.NumberFormat("en-IN", {
    style: "currency",
    currency: "INR",
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(paise / 100);
}

export function roundPaise(value: number): number {
  return Math.round(value * 100) / 100;
}

export function computeLine(quantity: number, ratePaise: number, taxRatePercent: number) {
  const taxablePaise = roundPaise(quantity * ratePaise);
  const taxPaise = roundPaise((taxablePaise * taxRatePercent) / 100);
  const totalPaise = taxablePaise + taxPaise;
  return { taxablePaise, taxPaise, totalPaise };
}

export function computeInvoiceTotals(lines: { quantity: number; ratePaise: number; taxRatePercent: number }[]) {
  let subtotalPaise = 0;
  let taxPaise = 0;
  let totalPaise = 0;
  for (const line of lines) {
    const { taxablePaise, taxPaise: lineTax, totalPaise: lineTotal } = computeLine(
      line.quantity,
      line.ratePaise,
      line.taxRatePercent,
    );
    subtotalPaise += taxablePaise;
    taxPaise += lineTax;
    totalPaise += lineTotal;
  }
  return { subtotalPaise, taxPaise, totalPaise: roundPaise(totalPaise) };
}
