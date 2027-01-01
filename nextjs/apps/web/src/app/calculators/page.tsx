import Link from "next/link";

const calculators = [
  { href: "/calculators/emi", label: "EMI Calculator" },
  { href: "/calculators/gst", label: "GST Calculator" },
  { href: "/calculators/interest", label: "Simple Interest Calculator" },
  { href: "/calculators/sip", label: "SIP Calculator" },
  { href: "/calculators/ppf", label: "PPF Calculator" },
  { href: "/calculators/income-tax", label: "Income Tax Calculator" },
  { href: "/calculators/loan", label: "Loan Calculator" },
  { href: "/calculators/epf", label: "EPF Calculator" },
  { href: "/calculators/nps", label: "NPS Calculator" },
  { href: "/calculators/gratuity", label: "Gratuity Calculator" },
  { href: "/calculators/retirement", label: "Retirement Calculator" },
  { href: "/calculators/lumpsum", label: "Lumpsum Calculator" },
  { href: "/calculators/cagr", label: "CAGR Calculator" },
  { href: "/calculators/xirr", label: "XIRR Calculator" },
  { href: "/calculators/credit-card-repayment", label: "Credit Card Repayment Calculator" },
  { href: "/calculators/loan-prepayment", label: "Loan Prepayment Calculator" },
  { href: "/calculators/take-home-salary", label: "Take-Home Salary Calculator" },
  { href: "/calculators/step-up-sip", label: "Step-Up SIP Calculator" },
];

export default function CalculatorsPage() {
  return (
    <div className="min-h-screen bg-gray-50 py-12 px-4">
      <div className="max-w-2xl mx-auto">
        <h1 className="text-3xl font-bold text-indigo-700 mb-2">Financial Calculators</h1>
        <p className="text-zinc-600 mb-6">Useful tools for planning and decisions.</p>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          {calculators.map((c) => (
            <Link
              key={c.href}
              href={c.href}
              className="rounded border border-zinc-200 bg-white px-4 py-3 text-sm font-medium text-foreground hover:border-indigo-300 hover:text-indigo-700 transition-colors"
            >
              {c.label}
            </Link>
          ))}
        </div>
      </div>
    </div>
  );
}
