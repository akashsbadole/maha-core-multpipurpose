// Artifacts: manual screenshots, visual baselines (toHaveScreenshot),
// PDF popup, file download, and native dialog handling.
// Video + trace are config-driven (video: retain-on-failure,
// trace: on-first-retry) — see tests/e2e/README.md for how to inspect them.
import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import { acceptDialogs, statePath, suffix } from './fixtures.js';

test('manual full-page screenshot is written to disk', async ({ page }) => {
  await page.goto('/login');
  await expect(page.getByLabel('Mobile number')).toBeVisible();
  const shot = 'test-results/manual/login.png';
  await page.screenshot({ path: shot, fullPage: true });
  expect(fs.existsSync(shot)).toBeTruthy();
});

test('visual baseline: login page', async ({ page }) => {
  await page.goto('/login');
  await expect(page.getByLabel('Mobile number')).toBeVisible();
  await expect(page).toHaveScreenshot('login.png', { maxDiffPixels: 200 });
});

test('visual baseline: register page', async ({ page }) => {
  await page.goto('/register');
  await expect(page.getByLabel('Business name')).toBeVisible();
  await expect(page).toHaveScreenshot('register.png', { maxDiffPixels: 200 });
});

test.describe('PDF popup (seeded retail invoice)', () => {
  test.use({ storageState: statePath('retail') });

  test('Download PDF produces a PDF download', async ({ page }) => {
    await page.goto('/invoices');
    await page.locator('table tbody tr', { hasText: 'E2E Seed Customer' }).first()
      .getByRole('link').first().click();
    await expect(page).toHaveURL(/\/invoices\/\d+$/);

    // The PDF response is an attachment, so the browser downloads it
    // rather than navigating the target=_blank tab.
    const [download] = await Promise.all([
      page.waitForEvent('download'),
      page.getByRole('link', { name: /Download PDF/ }).click(),
    ]);
    expect(download.suggestedFilename()).toMatch(/\.pdf$/i);
    await download.saveAs(`test-results/manual/${download.suggestedFilename()}`);
  });

  test('native confirm() dialog is accepted on party delete', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Dialog Party ${suffix()}`;

    await page.goto('/parties/create');
    await page.getByLabel('Name', { exact: true }).fill(name);
    await page.getByLabel('Mobile number').fill('98' + String(Date.now()).slice(-8));
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page).toHaveURL(/\/parties\/\d+$/);

    await page.getByRole('button', { name: 'Delete', exact: true }).click();
    await expect(page).toHaveURL(/\/parties$/);
    await expect(page.locator('table tbody tr', { hasText: name })).toHaveCount(0);
  });
});

test.describe('file download (dairy bank export CSV)', () => {
  test.use({ storageState: statePath('dairy') });

  test('CSV export triggers a download event', async ({ page }) => {
    await page.goto('/dairy/shares');
    await expect(page.getByRole('heading').first()).toBeVisible();
    const [download] = await Promise.all([
      page.waitForEvent('download'),
      page.locator('form[action*="bank-export"] button').click(),
    ]);
    expect(download.suggestedFilename()).toMatch(/\.csv$/i);
  });
});
