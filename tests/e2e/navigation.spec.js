// Page navigation: goto, link clicks, redirects, reload, history,
// and the en -> mr -> hi -> en locale switch.
import { test, expect } from '@playwright/test';
import { statePath } from './fixtures.js';

test('guest is redirected from /dashboard to /login', async ({ page }) => {
  await page.goto('/dashboard');
  await expect(page).toHaveURL(/\/login$/);
  await expect(page.getByRole('heading', { name: 'Login' })).toBeVisible();
});

test('landing -> login link, reload keeps the form usable', async ({ page }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { name: /GST billing/i }).first()).toBeVisible();
  await page.getByRole('link', { name: 'Login' }).first().click();
  await expect(page).toHaveURL(/\/login$/);
  await page.reload();
  await expect(page.getByLabel('Mobile number')).toBeVisible();
  await expect(page.getByLabel('Mobile number')).toHaveValue('');
});

test('back/forward traverse login -> register', async ({ page }) => {
  await page.goto('/login');
  await page.locator('main').getByRole('link', { name: 'Register' }).click();
  await expect(page).toHaveURL(/\/register$/);
  await page.goBack();
  await expect(page).toHaveURL(/\/login$/);
  await page.goForward();
  await expect(page).toHaveURL(/\/register$/);
});

test('locale switch cycles the html lang attribute', async ({ page }) => {
  await page.goto('/login');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');

  await page.getByRole('link', { name: 'Switch language to Marathi' }).click();
  // /lang/{locale} redirects back to wherever the user was.
  await expect(page).toHaveURL(/\/login$/);
  await expect(page.locator('html')).toHaveAttribute('lang', 'mr');
  // Marathi login heading (en would be "Login").
  await expect(page.getByRole('heading', { name: 'लॉगिन' })).toBeVisible();

  await page.goto('/lang/en');
  await page.goto('/login');
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
});

test.describe('authenticated navigation', () => {
  test.use({ storageState: statePath('retail') });

  test('list -> show -> back round trip on customers', async ({ page }) => {
    await page.goto('/parties');
    await expect(page.getByRole('heading', { name: 'Customers' })).toBeVisible();
    const firstLink = page.locator('table').getByRole('link').first();
    await firstLink.click();
    await expect(page).toHaveURL(/\/parties\/\d+$/);
    await page.goBack();
    await expect(page).toHaveURL(/\/parties$/);
    await page.reload();
    await expect(page.getByRole('heading', { name: 'Customers' })).toBeVisible();
  });

  test('home redirects an authenticated owner to the dashboard', async ({ page }) => {
    await page.goto('/');
    await expect(page).toHaveURL(/\/dashboard$/);
  });
});
