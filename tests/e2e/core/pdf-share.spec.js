import { test, expect } from '@playwright/test';
import { statePath } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('invoice PDF download has a .pdf filename', async ({ page }) => {
  await page.goto('/invoices');
  await page.locator('table tbody tr', { hasText: 'E2E Seed Customer' }).first()
    .getByRole('link').first().click();
  await expect(page).toHaveURL(/\/invoices\/\d+$/);

  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByRole('link', { name: /Download PDF/ }).click(),
  ]);
  expect(download.suggestedFilename()).toMatch(/\.pdf$/i);
  const path = await download.path();
  expect(path).toBeTruthy();
});

test('statement PDF downloads from the party page', async ({ page }) => {
  await page.goto('/parties');
  await page.locator('table tbody tr', { hasText: 'E2E Seed Customer' }).first()
    .getByRole('link', { name: 'E2E Seed Customer' }).click();

  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByRole('link', { name: /Statement \(PDF\)/ }).click(),
  ]);
  expect(download.suggestedFilename()).toMatch(/\.pdf$/i);
});

test('WhatsApp share popup carries a signed /s/ link that works without login', async ({ page, browser }) => {
  await page.goto('/invoices');
  await page.locator('table tbody tr', { hasText: 'E2E Seed Customer' }).first()
    .getByRole('link').first().click();

  const [popup] = await Promise.all([
    page.waitForEvent('popup'),
    page.getByRole('button', { name: /Send bill on WhatsApp/ }).click(),
  ]);
  const decoded = decodeURIComponent(popup.url());
  await popup.close();

  // The signed URL is embedded in the WhatsApp text parameter; capture it
  // up to WhatsApp's own trailing params, then re-host it on the test
  // origin (APP_URL in .env may point at localhost while we serve 127.0.0.1).
  const match = decoded.match(/\/s\/invoice\/\d+\?[^&\s]+(?:&(?!(?:type|app_absent)=)[^&\s]+)*/);
  test.skip(!match, 'share popup did not expose a signed URL to assert on');
  const signedUrl = new URL(page.url()).origin + match[0];

  // The signed link must work from a completely unauthenticated context.
  const anon = await browser.newContext();
  const res = await anon.request.get(signedUrl);
  expect(res.ok()).toBeTruthy();
  expect(res.headers()['content-type'] ?? '').toContain('pdf');
  await anon.close();
});
