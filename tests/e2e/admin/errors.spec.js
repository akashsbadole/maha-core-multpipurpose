import { test, expect } from '@playwright/test';
import { statePath } from '../fixtures.js';

test.use({ storageState: statePath('super-admin') });

test('error issues list renders with its status filter', async ({ page }) => {
  await page.goto('/admin/errors');
  await expect(page.getByRole('heading', { name: 'Error issues' })).toBeVisible();
  await expect(page.getByLabel('Status')).toBeVisible();
});

test.describe('non-admin denied', () => {
  test.use({ storageState: statePath('retail') });

  test('/admin/errors is forbidden for tenant owners', async ({ page }) => {
    const response = await page.goto('/admin/errors');
    expect(response.status()).toBe(403);
  });
});
