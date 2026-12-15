import { test, expect } from '@playwright/test';
import { acceptDialogs, createInvoice, createParty, statePath, suffix, tapButton } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('create with live JS totals, then void with confirm dialog', async ({ page }) => {
  acceptDialogs(page);
  const customer = `E2E Inv Party ${suffix()}`;
  await createParty(page, { name: customer });

  // Build the invoice manually here to assert the in-browser totals JS.
  await page.goto('/invoices/create');
  await page.getByLabel('Customer').selectOption({ label: customer });
  await page.getByLabel(/Item \/ service description 1/).fill('E2E widgets');
  await page.getByLabel(/Quantity 1/).fill('2');
  await page.getByLabel(/Rate \(₹\) 1/).fill('100');
  await page.getByLabel(/GST rate 1/).selectOption('5');
  // 2 x 100 exclusive of 5% GST -> subtotal 200.00, tax 10.00, total 210.00
  await expect(page.locator('#t-sub')).toHaveText('200.00');
  await expect(page.locator('#t-tax')).toHaveText('10.00');
  await expect(page.locator('#t-total')).toHaveText('210.00');

  await tapButton(page, page.getByRole('button', { name: 'Create invoice' }));
  await expect(page.locator('.flash')).toContainText('Invoice created.');
  await expect(page.getByText(/INV\//).first()).toBeVisible();

  await page.getByRole('button', { name: 'Void invoice' }).click();
  await expect(page.locator('.flash')).toContainText('Invoice voided.');
  await expect(page.getByText(/Void/).first()).toBeVisible();
});

test('credit note: valid amount issues, excessive amount is rejected', async ({ page }) => {
  const customer = `E2E CN Party ${suffix()}`;
  await createParty(page, { name: customer });
  await createInvoice(page, { customer, rate: '100', gst: '0' }); // total 100.00

  // Excessive credit note -> error flash, stays on the invoice.
  await page.getByLabel('Amount (₹)').fill('150');
  await page.getByLabel('Reason').fill('E2E too much');
  await page.getByRole('button', { name: 'Issue credit note' }).click();
  await expect(page.locator('.flash.err')).toContainText(/cannot exceed/);

  // Valid credit note -> success flash + listed under Credit Notes.
  await page.getByLabel('Amount (₹)').fill('40');
  await page.getByLabel('Reason').fill('E2E partial return');
  await page.getByRole('button', { name: 'Issue credit note' }).click();
  await expect(page.locator('.flash')).toContainText('Credit note issued.');
  await expect(page.getByText('E2E partial return')).toBeVisible();
});

test('validation: due date before issue date is rejected', async ({ page }) => {
  const customer = `E2E Due Party ${suffix()}`;
  await createParty(page, { name: customer });

  await page.goto('/invoices/create');
  await page.getByLabel('Customer').selectOption({ label: customer });
  await page.getByLabel('Invoice date').fill('2026-12-10');
  await page.getByLabel('Due date').fill('2026-12-01');
  await page.getByLabel(/Item \/ service description 1/).fill('E2E goods');
  await page.getByLabel(/Rate \(₹\) 1/).fill('50');
  await tapButton(page, page.getByRole('button', { name: 'Create invoice' }));
  await expect(page.getByRole('alert').first()).toContainText(/due date field must be a date after or equal to issue date/i);
});
