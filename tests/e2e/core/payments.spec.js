import { test, expect } from '@playwright/test';
import { acceptDialogs, createInvoice, createParty, statePath, suffix } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('record a full payment: invoice flips to Paid; deleting it flips back', async ({ page }) => {
  acceptDialogs(page);
  const customer = `E2E Pay Party ${suffix()}`;
  const partyUrl = await createParty(page, { name: customer });
  await createInvoice(page, { customer, rate: '100', gst: '0' }); // 100.00 due

  await page.goto(partyUrl);
  await page.getByRole('link', { name: 'Receive payment' }).click();
  await expect(page).toHaveURL(/\/parties\/\d+\/payments\/create$/);
  await page.getByLabel('Amount (₹)').fill('100');
  await page.getByLabel('Method').selectOption('upi');
  await page.getByLabel('Reference (UTR / cheque no.)').fill('E2EUTR1');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('.flash')).toContainText('Payment recorded.');

  await page.goto('/invoices');
  const row = page.locator('table tbody tr', { hasText: customer }).first();
  await expect(row).toContainText('Paid');

  // Delete the payment from the party payments list -> invoice unpaid again.
  await page.goto(partyUrl);
  await page.getByRole('link', { name: 'Payments' }).click();
  await expect(page).toHaveURL(/\/parties\/\d+\/payments$/);
  await page.getByRole('button', { name: /Delete payment/ }).first().click();
  await expect(page.locator('.flash')).toContainText('Payment deleted.');

  await page.goto('/invoices');
  await expect(page.locator('table tbody tr', { hasText: customer }).first()).toContainText('Unpaid');
});

test('partial payment shows Partly paid on the invoices list', async ({ page }) => {
  const customer = `E2E Part Party ${suffix()}`;
  const partyUrl = await createParty(page, { name: customer });
  await createInvoice(page, { customer, rate: '100', gst: '0' });

  await page.goto(`${partyUrl}/payments/create`);
  await page.getByLabel('Amount (₹)').fill('40');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('.flash')).toContainText('Payment recorded.');

  await page.goto('/invoices');
  await expect(page.locator('table tbody tr', { hasText: customer }).first()).toContainText('Partly paid');
});
