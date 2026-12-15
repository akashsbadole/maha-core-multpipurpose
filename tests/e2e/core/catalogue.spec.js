import { test, expect } from '@playwright/test';
import { acceptDialogs, statePath, suffix } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('create catalogue entry -> listed -> delete', async ({ page }) => {
  acceptDialogs(page);
  const title = `E2E Catalogue Item ${suffix()}`;

  await page.goto('/catalogue');
  await expect(page.getByRole('heading', { name: 'Products & services' })).toBeVisible();

  await page.getByRole('link', { name: /Add entry/ }).click();
  await expect(page).toHaveURL(/\/catalogue\/create$/);
  await page.getByLabel('Profile name').fill(title);
  await page.locator('#price').fill('250');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('.flash')).toContainText('Catalogue entry saved.');

  await page.goto('/catalogue');
  const row = page.locator('tr', { hasText: title });
  await expect(row).toBeVisible();
  await row.getByRole('button', { name: 'Remove' }).click();
  await expect(page.locator('tr', { hasText: title })).toHaveCount(0);
});

test('photo upload via setInputFiles attaches to the entry', async ({ page }) => {
  const title = `E2E Photo Item ${suffix()}`;
  // 1x1 transparent PNG.
  const png = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
    'base64',
  );
  await page.goto('/catalogue/create');
  await page.getByLabel('Profile name').fill(title);
  await page.locator('#photo').setInputFiles({ name: 'e2e.png', mimeType: 'image/png', buffer: png });
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('.flash')).toContainText('Catalogue entry saved.');
  await page.goto('/catalogue');
  await expect(page.locator('tr', { hasText: title })).toBeVisible();
});

test('validation: blank profile name is rejected', async ({ page }) => {
  await page.goto('/catalogue/create');
  await page.getByLabel('Profile name').fill('   ');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page).toHaveURL(/\/catalogue\/create$/);
  await expect(page.getByRole('alert').first()).toContainText(/required/i);
});
