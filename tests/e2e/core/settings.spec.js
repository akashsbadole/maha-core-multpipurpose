import { test, expect } from '@playwright/test';
import { statePath, suffix } from '../fixtures.js';

test.describe('owner', () => {
  test.use({ storageState: statePath('retail') });

  test('business name update saves with flash', async ({ page }) => {
    await page.goto('/settings');
    await expect(page.getByRole('heading', { name: 'Settings' })).toBeVisible();
    const businessForm = page.locator('form').filter({ has: page.getByLabel('Business name') });
    const name = `E2E Retail ${suffix()}`;
    await page.getByLabel('Business name').fill(name);
    await businessForm.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.locator('.flash')).toContainText('Saved.');
    await expect(page.getByLabel('Business name')).toHaveValue(name);
  });

  test('invalid GSTIN format is rejected', async ({ page }) => {
    await page.goto('/settings');
    const businessForm = page.locator('form').filter({ has: page.getByLabel('Business name') });
    await page.getByLabel('GSTIN').fill('NOT-A-GSTIN');
    await businessForm.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.getByRole('alert').first()).toBeVisible();
    await expect(page.getByLabel('GSTIN')).toHaveAttribute('aria-invalid', 'true');
  });
});

test.describe('viewer (no settings.manage)', () => {
  test.use({ storageState: statePath('retail-viewer') });

  test('settings page is forbidden', async ({ page }) => {
    const response = await page.goto('/settings');
    expect(response.status()).toBe(403);
  });
});
