import puppeteer from "puppeteer";

export interface InvoicePdfData {
  id: number;
  invoiceNumber: string;
  financialYear: string;
  documentType: string;
  status: string;
  issueDate: Date;
  dueDate: Date | null;
  party: { name: string; phone: string | null; address: string | null; gstin: string | null } | null;
  tenant: { name: string; address: string | null; gstin: string | null; phone: string | null; invoicePrefix: string };
  items: Array<{ description: string; quantity: number; ratePaise: number; taxRateBps: number; taxablePaise: number; taxPaise: number; totalPaise: number; hsnSac?: string | null }>;
  subtotalPaise: number;
  taxPaise: number;
  totalPaise: number;
  currency: string;
  notes: string | null;
}

const baseUrl = process.env.APP_URL || "http://localhost:3000";

function money(paise: number): string {
  return new Intl.NumberFormat("en-IN", { style: "currency", currency: "INR", minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(paise / 100);
}

function statusBadge(status: string): string {
  const styles: Record<string, string> = {
    issued: "background:#dcfce7;color:#166534;border:1px solid #86efac",
    paid: "background:#bfdbfe;color:#1d4ed8;border:1px solid #93c5fd",
    draft: "background:#fef3c7;color:#92400e;border:1px solid #fcd34d",
    cancelled: "background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe",
  };
  return `<span style="font-size:7pt;padding:2px 6px;border-radius:8px;${styles[status] || styles.issued}">${status}</span>`;
}

export function invoiceHtml(data: InvoicePdfData): string {
  const rows = data.items
    .map(
      (item, i) => `
    <tr>
      <td class="text-center">${i + 1}</td>
      <td>${item.description}${item.hsnSac ? `<br><span style="font-size:7pt;color:#64748b">HSN/SAC: ${item.hsnSac}</span>` : ""}</td>
      <td class="text-right">${item.quantity}</td>
      <td class="text-right">${money(item.ratePaise)}</td>
      <td class="text-right">${(item.taxRateBps / 100).toFixed(2)}%</td>
      <td class="text-right">${money(item.taxablePaise)}</td>
      <td class="text-right">${money(item.taxPaise)}</td>
      <td class="text-right font-weight-bold">${money(item.totalPaise)}</td>
    </tr>
    `,
    )
    .join("");

  return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;700&family=Mukta:wght@400;700&display=swap" rel="stylesheet">
<style>
  @page {
    size: A4;
    margin: 16mm 14mm 18mm 14mm;
    @bottom-center {
      content: "${data.invoiceNumber} · Page " counter(page) " of " counter(pages);
      font-family: "Mukta", sans-serif;
      font-size: 7pt;
      color: #64748b;
    }
    @top-right {
      content: "TAX INVOICE";
      font-family: "Mukta", sans-serif;
      font-size: 7pt;
      color: #94a3b8;
      letter-spacing: 1px;
    }
  }
  * { box-sizing: border-box; }
  body { font-family: "Mukta", "Noto Sans Devanagari", sans-serif; font-size: 9pt; color: #111; line-height: 1.4; margin: 0; }
  .invoice { max-width: 100%; }
  .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
  .brand { font-size: 17pt; font-weight: 700; letter-spacing: 0.5px; color: #0f172a; }
  .brand-sub { font-size: 8pt; color: #475569; margin-top: 2px; }
  .meta { text-align: right; font-size: 8.5pt; }
  .meta div { margin: 1px 0; }
  .doc-type { font-size: 11pt; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin: 10px 0 6px 0; color: #2563eb; }
  .status-badge { float: right; font-size: 7pt; padding: 2px 8px; border-radius: 8px; margin-top: 2px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; font-size: 8.5pt; }
  th { background: #f8fafc; color: #475569; font-weight: 700; }
  td.text-center, th.text-center { text-align: center; }
  td.text-right, th.text-right { text-align: right; }
  .font-weight-bold { font-weight: 700; }
  .party-table { margin-bottom: 14px; }
  .party-table th { width: 30%; }
  .notes { margin: 14px 0; font-size: 8.5pt; color: #334155; background: #f8fafc; padding: 10px; border-radius: 6px; border: 1px solid #e2e8f0; }
  .totals { width: 100%; border-collapse: collapse; margin-top: 10px; }
  .totals td { border: 1px solid #cbd5e1; padding: 7px 9px; font-size: 9pt; }
  .totals .label { text-align: right; width: 60%; color: #475569; }
  .totals .value { text-align: right; font-variant-numeric: tabular-nums; }
  .grand { font-weight: 700; font-size: 11pt; background: #eef2f7; color: #0f172a; }
  .footer { margin-top: 26px; font-size: 7pt; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 8px; text-align: center; }
  .page-break { page-break-before: always; }
  .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
</style>
</head>
<body>
  <div class="invoice">
    <div class="header">
      <div>
        <div class="brand">${data.tenant.name}</div>
        <div class="brand-sub">${data.tenant.address || ""}${data.tenant.gstin ? " · GSTIN: " + data.tenant.gstin : ""}${data.tenant.phone ? " · Ph: " + data.tenant.phone : ""}</div>
      </div>
      <div class="meta">
        <div style="font-weight:700;font-size:10pt">${data.invoiceNumber}</div>
        <div>Issue: ${new Date(data.issueDate).toLocaleDateString("en-IN")}</div>
        ${data.dueDate ? `<div>Due: ${new Date(data.dueDate).toLocaleDateString("en-IN")}</div>` : ""}
        <div style="margin-top:4px">${statusBadge(data.status)}</div>
      </div>
    </div>

    <div class="doc-type">${data.documentType.replace("-", " ").replace(/\b\w/g, (c) => c.toUpperCase())}</div>

    ${data.party ? `
    <table class="party-table">
      <thead><tr><th>Bill To</th><th>Phone</th><th>GSTIN</th></tr></thead>
      <tbody>
        <tr>
          <td>${data.party.name}</td>
          <td>${data.party.phone || "—"}</td>
          <td>${data.party.gstin || "—"}</td>
        </tr>
      </tbody>
    </table>
    ` : ""}

    ${data.notes ? `<div class="notes"><strong>Notes:</strong> ${data.notes}</div>` : ""}

    <table>
      <thead>
        <tr>
          <th style="width:4%" class="text-center">#</th>
          <th>Description</th>
          <th class="text-right" style="width:9%">Qty</th>
          <th class="text-right" style="width:16%">Rate</th>
          <th class="text-right" style="width:10%">Tax %</th>
          <th class="text-right" style="width:16%">Taxable</th>
          <th class="text-right" style="width:14%">Tax</th>
          <th class="text-right" style="width:17%">Total</th>
        </tr>
      </thead>
      <tbody>${rows}</tbody>
    </table>

    <table class="totals">
      <tbody>
        <tr><td class="label">Subtotal</td><td class="value">${money(data.subtotalPaise)}</td></tr>
        <tr><td class="label">Tax (GST)</td><td class="value">${money(data.taxPaise)}</td></tr>
        <tr class="grand"><td class="label">Total ${data.currency}</td><td class="value">${money(data.totalPaise)}</td></tr>
      </tbody>
    </table>

    <div class="footer">
      Generated from ${baseUrl} · Invoice ${data.invoiceNumber} · FY ${data.financialYear} · ${new Date().toLocaleDateString("en-IN")}
    </div>
  </div>
</body>
</html>`;
}

export async function htmlToPdf(html: string): Promise<Uint8Array> {
  const browser = await puppeteer.launch({ headless: true, args: ["--no-sandbox", "--disable-setuid-sandbox", "--disable-dev-shm-usage"] });
  try {
    const page = await browser.newPage();
    await page.setContent(html, { waitUntil: "load" });
    const buffer = await page.pdf({ format: "A4", printBackground: true, margin: { top: "16mm", right: "14mm", bottom: "18mm", left: "14mm" } });
    return new Uint8Array(buffer.buffer, buffer.byteOffset, buffer.byteLength);
  } finally {
    await browser.close();
  }
}

export interface StatementPdfData {
  tenant: { name: string; address: string | null; gstin: string | null; phone: string | null };
  party: { name: string; phone: string | null; address: string | null; gstin: string | null };
  invoices: Array<{ invoiceNumber: string; issueDate: Date; totalPaise: number; paidPaise: number; balancePaise: number }>;
  totalPaise: number;
  paidPaise: number;
  balancePaise: number;
}

export function statementHtml(data: StatementPdfData): string {
  const rows = data.invoices
    .map(
      (inv) => `
    <tr>
      <td>${inv.invoiceNumber}</td>
      <td>${new Date(inv.issueDate).toLocaleDateString("en-IN")}</td>
      <td class="text-right">${money(inv.totalPaise)}</td>
      <td class="text-right">${money(inv.paidPaise)}</td>
      <td class="text-right">${money(inv.balancePaise)}</td>
    </tr>
    `,
    )
    .join("");

  return `<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><style>
  @page { size: A4; margin: 16mm 14mm 18mm 14mm; }
  * { box-sizing: border-box; }
  body { font-family: sans-serif; font-size: 9pt; color: #111; }
  .header { display: flex; justify-content: space-between; margin-bottom: 20px; }
  .brand { font-size: 17pt; font-weight: 700; color: #0f172a; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  th, td { border: 1px solid #cbd5e1; padding: 7px 9px; font-size: 8.5pt; }
  th { background: #f8fafc; color: #475569; font-weight: 700; }
  td.text-right, th.text-right { text-align: right; }
  .totals { font-weight: 700; background: #eef2f7; }
</style></head><body>
  <div class="header">
    <div><div class="brand">${data.tenant.name}</div><div style="font-size:8pt;color:#475569">${data.tenant.address || ""}</div></div>
    <div style="text-align:right"><div style="font-weight:700;font-size:10pt">ACCOUNT STATEMENT</div><div style="font-size:8.5pt">Party: ${data.party.name}</div></div>
  </div>
  <table>
    <thead><tr><th>Invoice</th><th>Date</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th></tr></thead>
    <tbody>${rows}</tbody>
    <tfoot><tr class="totals"><td colspan="2">Total</td><td class="text-right">${money(data.totalPaise)}</td><td class="text-right">${money(data.paidPaise)}</td><td class="text-right">${money(data.balancePaise)}</td></tr></tfoot>
  </table>
</body></html>`;
}

export async function generateStatementPdf(data: StatementPdfData): Promise<Uint8Array> {
  return htmlToPdf(statementHtml(data));
}

export interface ReceiptPdfData {
  tenant: { name: string; address: string | null; gstin: string | null; phone: string | null };
  party: { name: string; phone: string | null } | null;
  payment: { id: number; amountPaise: number; method: string; paidAt: Date; notes: string | null };
  invoiceNumber: string | null;
}

export function receiptHtml(data: ReceiptPdfData): string {
  return `<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><style>
  @page { size: A4; margin: 16mm 14mm 18mm 14mm; }
  * { box-sizing: border-box; }
  body { font-family: sans-serif; font-size: 9pt; color: #111; }
  .header { display: flex; justify-content: space-between; margin-bottom: 20px; }
  .brand { font-size: 17pt; font-weight: 700; color: #0f172a; }
  .row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #e2e8f0; }
  .label { color: #475569; }
  .value { font-weight: 600; }
  .grand { font-size: 14pt; font-weight: 700; color: #0f172a; margin-top: 12px; }
</style></head><body>
  <div class="header">
    <div><div class="brand">${data.tenant.name}</div><div style="font-size:8pt;color:#475569">${data.tenant.address || ""}</div></div>
    <div style="text-align:right"><div style="font-weight:700;font-size:10pt">PAYMENT RECEIPT</div><div style="font-size:8.5pt">Receipt #${data.payment.id}</div></div>
  </div>
  <div class="row"><span class="label">Received from</span><span class="value">${data.party?.name || "—"}</span></div>
  <div class="row"><span class="label">Phone</span><span class="value">${data.party?.phone || "—"}</span></div>
  <div class="row"><span class="label">Amount</span><span class="value">${money(data.payment.amountPaise)}</span></div>
  <div class="row"><span class="label">Method</span><span class="value">${data.payment.method}</span></div>
  <div class="row"><span class="label">Date</span><span class="value">${new Date(data.payment.paidAt).toLocaleDateString("en-IN")}</span></div>
  ${data.invoiceNumber ? `<div class="row"><span class="label">Invoice</span><span class="value">${data.invoiceNumber}</span></div>` : ""}
  ${data.payment.notes ? `<div class="row"><span class="label">Notes</span><span class="value">${data.payment.notes}</span></div>` : ""}
  <div class="grand">Total: ${money(data.payment.amountPaise)}</div>
</body></html>`;
}

export async function generateReceiptPdf(data: ReceiptPdfData): Promise<Uint8Array> {
  return htmlToPdf(receiptHtml(data));
}

export async function generateInvoicePdf(data: InvoicePdfData): Promise<Uint8Array> {
  return htmlToPdf(invoiceHtml(data));
}
