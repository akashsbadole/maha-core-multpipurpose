export function financialYearFor(date: Date): string {
  const y = date.getFullYear();
  const m = date.getMonth() + 1;
  if (m >= 4) {
    return `${y}-${String(y + 1).slice(-2)}`;
  }
  return `${y - 1}-${String(y).slice(-2)}`;
}

export function financialYearRange(financialYear: string): { from: Date; to: Date } {
  const [start, end] = financialYear.split("-").map(Number);
  return {
    from: new Date(Date.UTC(start, 3, 1)),
    to: new Date(Date.UTC(end + 2000, 2, 31, 23, 59, 59)),
  };
}
