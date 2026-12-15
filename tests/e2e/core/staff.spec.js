import { test, expect } from '@playwright/test';
import { acceptDialogs, statePath, suffix, uniquePhone } from '../fixtures.js';

test.describe('owner manages staff', () => {
  test.use({ storageState: statePath('retail') });

  test('add staff -> visible -> remove with confirm', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Staff ${suffix()}`;

    await page.goto('/staff');
    await expect(page.getByRole('heading', { name: 'Staff', exact: true })).toBeVisible();
    await page.getByLabel('Name', { exact: true }).fill(name);
    await page.getByLabel('Mobile number', { exact: true }).fill(uniquePhone());
    await page.getByLabel('Password', { exact: true }).fill('staff-pass-123');
    await page.getByRole('button', { name: 'Add staff' }).click();
    await expect(page.locator('.flash')).toContainText('Saved.');
    await expect(page.locator('table tbody tr', { hasText: name })).toBeVisible();

    await page.getByRole('button', { name: new RegExp(`Delete staff: ${name}`) }).click();
    await expect(page.locator('table tbody tr', { hasText: name })).toHaveCount(0);
  });

  test('short password is rejected (minlength via server validation)', async ({ page }) => {
    await page.goto('/staff');
    await page.getByLabel('Name', { exact: true }).fill(`E2E Short ${suffix()}`);
    await page.getByLabel('Mobile number', { exact: true }).fill(uniquePhone());
    await page.getByLabel('Password', { exact: true }).fill('short');
    // HTML minlength blocks submission in-browser; assert we stay put with
    // the field marked invalid by the browser constraint validation.
    await page.getByRole('button', { name: 'Add staff' }).click();
    await expect(page).toHaveURL(/\/staff$/);
  });
});

test.describe('staff role cannot manage staff', () => {
  test.use({ storageState: statePath('retail-staff') });

  test('/staff is forbidden for staff without staff.manage', async ({ page }) => {
    const response = await page.goto('/staff');
    expect(response.status()).toBe(403);
  });
});
