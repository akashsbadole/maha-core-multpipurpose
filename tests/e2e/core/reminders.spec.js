import { test, expect } from '@playwright/test';
import { createInvoice, createParty, statePath, suffix, tapButton, uniquePhone } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('overdue customer shows on the reminders list', async ({ page }) => {
  const customer = `E2E Overdue ${suffix()}`;
  await createParty(page, { name: customer, phone: uniquePhone() });

  // Backdated invoice via the create form (due date in the past).
  await page.goto('/invoices/create');
  await page.getByLabel('Customer').selectOption({ label: customer });
  await page.getByLabel('Invoice date').fill('2026-11-01');
  await page.getByLabel('Due date').fill('2026-11-05');
  await page.getByLabel(/Item \/ service description 1/).fill('E2E overdue goods');
  await page.getByLabel(/Rate \(₹\) 1/).fill('500');
  await tapButton(page, page.getByRole('button', { name: 'Create invoice' }));
  await expect(page.locator('.flash')).toContainText('Invoice created.');

  await page.goto('/reminders');
  await expect(page.getByRole('heading', { name: 'Payment reminders' })).toBeVisible();
  await expect(page.getByText(customer)).toBeVisible();
});

test('WhatsApp reminder button opens a WhatsApp popup (never sends)', async ({ page }) => {
  const customer = `E2E Seed Customer`; // has a seeded unpaid invoice
  await page.goto('/parties');
  await page.locator('table tbody tr', { hasText: customer }).first()
    .getByRole('link', { name: customer }).click();
  await expect(page).toHaveURL(/\/parties\/\d+$/);

  const [popup] = await Promise.all([
    page.waitForEvent('popup'),
    page.getByRole('button', { name: /WhatsApp reminder/ }).click(),
  ]);
  expect(popup.url()).toContain('whatsapp.com/send');
  expect(popup.url()).toContain('phone=');
  await popup.close();
});
