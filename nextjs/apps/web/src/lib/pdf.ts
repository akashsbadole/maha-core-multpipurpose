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
  items: Array<{ description: string; quantity: number; ratePaise: number; taxRateBps: number; taxablePaise: number; taxPaise: number; totalPaise: number }>;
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

export function invoiceHtml(data: InvoicePdfData): string {
  const rows = data.items
    .map(
      (item, i) => `
    <tr>
      <td>${i + 1}</td>
      <td>${item.description}</td>
      <td class="text-right">${item.quantity}</td>
      <td class="text-right">${money(item.ratePaise)}</td>
      <td class="text-right">${(item.taxRateBps / 100).toFixed(2)}%</td>
      <td class="text-right">${money(item.taxablePaise)}</td>
      <td class="text-right">${money(item.taxPaise)}</td>
      <td class="text-right">${money(item.totalPaise)}</td>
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
  @page { size: A4; margin: 14mm 12mm 16mm 12mm; }
  * { box-sizing: border-box; }
  body { font-family: "Mukta", "Noto Sans Devanagari", sans-serif; font-size: 9pt; color: #111; line-height: 1.4; }
  .invoice { max-width: 100%; }
  .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; }
  .brand { font-size: 16pt; font-weight: 700; letter-spacing: 0.5px; }
  .meta { text-align: right; font-size: 8.5pt; }
  .doc-type { font-size: 10pt; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; font-size: 8.5pt; }
  th { background: #f1f5f9; }
  td.text-right, th.text-right { text-align: right; }
  .totals { width: 100%; border-collapse: collapse; margin-top: 8px; }
  .totals td { border: 1px solid #cbd5e1; padding: 6px 8px; font-size: 9pt; }
  .totals .label { text-align: right; width: 60%; }
  .totals .value { text-align: right; }
  .grand { font-weight: 700; font-size: 11pt; background: #eef2f7; }
  .footer { margin-top: 24px; font-size: 7.5pt; color: #475569; border-top: 1px solid #cbd5e1; padding-top: 8px; }
  .notes { margin-bottom: 12px; font-size: 8.5pt; color: #334155; }
</style>
</head>
<body>
  <div class="invoice">
    <div class="header">
      <div>
        <div class="brand">${data.tenant.name}</div>
        <div style="font-size:8pt;color:#475569">${data.tenant.address || ""}${data.tenant.gstin ? " · GSTIN: " + data.tenant.gstin : ""}</div>
      </div>
      <div class="meta">
        <div style="font-weight:700">${data.invoiceNumber}</div>
        <div>Issue: ${new Date(data.issueDate).toLocaleDateString("en-IN")}</div>
        ${data.dueDate ? `<div>Due: ${new Date(data.dueDate).toLocaleDateString("en-IN")}</div>` : ""}
      </div>
    </div>

    <div class="doc-type">${data.documentType.replace("-", " ").replace(/\b\w/g, (c) => c.toUpperCase())}</div>

    ${data.party ? `
    <table>
      <thead><tr><th style="width:56%">Customer</th><th>Phone</th><th>GSTIN</th></tr></thead>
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
          <th style="width:4%">#</th>
          <th>Description</th>
          <th class="text-right" style="width:10%">Qty</th>
          <th class="text-right" style="width:16%">Rate</th>
          <th class="text-right" style="width:10%">Tax %</th>
          <th class="text-right" style="width:16%">Taxable</th>
          <th class="text-right" style="width:14%">Tax</th>
          <th class="text-right" style="width:16%">Total</th>
        </tr>
      </thead>
      <tbody>${rows}</tbody>
    </table>

    <table class="totals">
      <tbody>
        <tr><td class="label">Subtotal</td><td class="value">${money(data.subtotalPaise)}</td></tr>
        <tr><td class="label">Tax</td><td class="value">${money(data.taxPaise)}</td></tr>
        <tr class="grand"><td class="label">Total ${data.currency}</td><td class="value">${money(data.totalPaise)}</td></tr>
      </tbody>
    </table>

    <div class="footer">
      Generated from ${baseUrl} · ${data.invoiceNumber} · ${data.financialYear} · ${new Date().toLocaleDateString("en-IN")}
    </div>
  </div>
</body>
</html>`;
}

export async function generateInvoicePdf(data: InvoicePdfData): Promise<Uint8Array> {
  const html = invoiceHtml(data);
  const browser = await puppeteer.launch({ headless: true, args: ["--no-sandbox", "--disable-setuid-sandbox"] });
  try {
    const page = await browser.newPage();
    await page.setContent(html, { waitUntil: "load" });
    const buffer = await page.pdf({ format: "A4", printBackground: true, margin: { top: "14mm", right: "12mm", bottom: "16mm", left: "12mm" } });
    return new Uint8Array(buffer.buffer, buffer.byteOffset, buffer.byteLength);
  } finally {
    await browser.close();
  }
}