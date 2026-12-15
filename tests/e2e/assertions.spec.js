// Web-first assertions: every expect auto-retries. No waitForTimeout
// anywhere in the suite; expect.poll is used only for count-style checks.
import { test, expect } from '@playwright/test';
import { statePath } from './fixtures.js';

test('title, heading, field values and focus on the login page', async ({ page }) => {
  await page.goto('/login');
  await expect(page).toHaveTitle(/^Login/);
  await expect(page.getByRole('heading', { name: 'Login' })).toBeVisible();

  // The phone input has autofocus in the Blade view.
  await expect(page.getByLabel('Mobile number')).toBeFocused();
  await expect(page.getByLabel('Mobile number')).toHaveValue('');
  await expect(page.getByLabel('Password', { exact: true })).toBeEmpty();

  await page.getByLabel('Mobile number').fill('9000000001');
  await expect(page.getByLabel('Mobile number')).toHaveValue('9000000001');
  await expect(page.getByRole('button', { name: 'Login' })).toBeEnabled();

  // Keyboard flow: Tab from the filled field reaches the password field.
  await page.getByLabel('Mobile number').press('Tab');
  await expect(page.getByLabel('Password', { exact: true })).toBeFocused();
});

test('soft assertions collect multiple failures without stopping', async ({ page }) => {
  await page.goto('/login');
  await expect.soft(page.getByRole('link', { name: 'Register' }).first()).toBeVisible();
  await expect.soft(page.getByLabel('Mobile number')).toBeVisible();
  await expect.soft(page.getByLabel('Password', { exact: true })).toBeVisible();
  await expect.soft(page.getByText(/Create an account/)).toBeVisible();
});

test.describe('polling assertions on authenticated lists', () => {
  test.use({ storageState: statePath('retail') });

  test('expect.poll waits for seeded customer rows', async ({ page }) => {
    await page.goto('/parties');
    await expect.poll(async () => page.locator('table tbody tr').count()).toBeGreaterThan(0);
    const rowCount = await page.locator('table tbody tr').count();
    expect(rowCount).toBeGreaterThan(0);
    await expect(page.locator('table tbody tr').first()).toContainText('E2E Seed Customer');
  });

  test('dashboard stat cards render amounts', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page.getByText('Total receivable')).toBeVisible();
    await expect(page.getByText('Overdue amount')).toBeVisible();
    await expect(page.getByText('Collected today')).toBeVisible();
  });
});
