import { test, expect } from '@playwright/test';
import { acceptDialogs, createInvoice, createParty, statePath, suffix, uniquePhone } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('create -> show -> edit -> delete a customer', async ({ page }) => {
  acceptDialogs(page);
  const name = `E2E Party ${suffix()}`;
  const phone = uniquePhone();

  const showUrl = await createParty(page, { name, phone });
  await expect(page.getByRole('heading', { name, exact: true })).toBeVisible();

  await page.goto('/parties');
  await expect(page.locator('table tbody tr', { hasText: name })).toBeVisible();

  // Edit via the show page.
  await page.goto(showUrl);
  await page.getByRole('link', { name: 'Edit customer' }).click();
  await expect(page).toHaveURL(/\/parties\/\d+\/edit$/);
  const edited = `${name} Edited`;
  await page.getByLabel('Name', { exact: true }).fill(edited);
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('.flash')).toContainText('Saved.');
  await expect(page.getByRole('heading', { name: edited, exact: true })).toBeVisible();

  // Delete (native confirm accepted via helper).
  await page.getByRole('button', { name: 'Delete', exact: true }).click();
  await expect(page).toHaveURL(/\/parties$/);
  await expect(page.locator('table tbody tr', { hasText: edited })).toHaveCount(0);
});

test('validation: blank name is rejected by the server', async ({ page }) => {
  await page.goto('/parties/create');
  await page.getByLabel('Name', { exact: true }).fill('   ');
  await page.getByLabel('Mobile number').fill(uniquePhone());
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page).toHaveURL(/\/parties\/create$/);
  await expect(page.getByRole('alert').first()).toContainText(/required/i);
  await expect(page.getByLabel('Name', { exact: true })).toHaveAttribute('aria-invalid', 'true');
});

test('delete is blocked when invoices exist', async ({ page }) => {
  acceptDialogs(page);
  const name = `E2E Blocked ${suffix()}`;
  await createParty(page, { name });
  await createInvoice(page, { customer: name });

  await page.goto('/parties');
  await page.locator('table tbody tr', { hasText: name }).getByRole('link', { name }).click();
  await page.getByRole('button', { name: 'Delete', exact: true }).click();
  await expect(page.locator('.flash.err')).toContainText(/cannot be deleted/);
});
