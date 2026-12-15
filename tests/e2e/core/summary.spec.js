import { test, expect } from '@playwright/test';
import { statePath } from '../fixtures.js';

test.describe('owner', () => {
  test.use({ storageState: statePath('retail') });

  test('daily summary renders with totals', async ({ page }) => {
    await page.goto('/summary');
    await expect(page.getByRole('heading', { name: 'Daily summary' })).toBeVisible();
    await expect(page.locator('body')).toContainText(/Cash|UPI|Bank|Cheque|₹/);
  });
});

test.describe('viewer (no reports.summary)', () => {
  test.use({ storageState: statePath('retail-viewer') });

  test('/summary is forbidden', async ({ page }) => {
    const response = await page.goto('/summary');
    expect(response.status()).toBe(403);
  });
});
