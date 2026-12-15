import { test, expect } from '@playwright/test';
import { statePath } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('dashboard renders stats and quick actions', async ({ page }) => {
  await page.goto('/dashboard');
  await expect(page.getByRole('heading', { name: 'Today at a glance' })).toBeVisible();
  await expect(page.getByText('Total receivable')).toBeVisible();
  await expect(page.getByText('Overdue amount')).toBeVisible();
  await expect(page.getByText('Collected today')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Highest dues' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Recent invoices' })).toBeVisible();

  await page.getByRole('link', { name: /New invoice/ }).click();
  await expect(page).toHaveURL(/\/invoices\/create$/);
});

test('seeded customer appears under highest dues', async ({ page }) => {
  await page.goto('/dashboard');
  await expect(page.getByRole('link', { name: 'E2E Seed Customer', exact: true })).toBeVisible();
});
