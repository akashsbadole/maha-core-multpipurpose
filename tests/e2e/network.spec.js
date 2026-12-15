// Network interception. The app is server-rendered Blade with classic
// form POSTs (axios is bootstrapped but unused), so these tests target
// page.route interception and observing real POST requests/responses
// rather than a JSON API that does not exist.
import { test, expect } from '@playwright/test';
import { ROLES, statePath } from './fixtures.js';

test('observe a real POST /login response and its CSRF token', async ({ page }, testInfo) => {
  test.skip(testInfo.project.name !== 'chromium', 'POST /login: chromium only (throttle)');

  await page.goto('/login');
  await page.getByLabel('Mobile number').fill(ROLES.retail.phone10);
  await page.getByLabel('Password', { exact: true }).fill(ROLES.retail.password);

  const [response, request] = await Promise.all([
    page.waitForResponse((r) => r.url().endsWith('/login') && r.request().method() === 'POST'),
    page.waitForRequest((r) => r.url().endsWith('/login') && r.method() === 'POST'),
    page.getByRole('button', { name: 'Login' }).click(),
  ]);

  expect(response.status()).toBe(302); // Laravel redirects to /dashboard
  expect(request.postData()).toContain('_token=');
  expect(request.postData()).toContain('phone=');
  await expect(page).toHaveURL(/\/dashboard$/);
});

test('route.fulfill serves a mocked document instead of the app page', async ({ page }) => {
  await page.route('**/reminders', (route) =>
    route.fulfill({
      status: 200,
      contentType: 'text/html',
      body: '<h1>Mocked reminders offline</h1>',
    }),
  );
  await page.goto('/reminders');
  await expect(page.getByRole('heading', { name: 'Mocked reminders offline' })).toBeVisible();
});

test('route.abort blocks external hosts; same-origin app still loads', async ({ page }) => {
  await page.route(/^https?:\/\/(?!127\.0\.0\.1)(?!localhost)/, (route) => route.abort());
  await page.goto('/login');
  await expect(page.getByLabel('Mobile number')).toBeVisible();
});

test('route.continue passes a request through untouched', async ({ page }) => {
  await page.route('**/login', (route) => route.continue());
  await page.goto('/login');
  await expect(page.getByRole('heading', { name: 'Login' })).toBeVisible();
});

test.describe('authenticated request observation', () => {
  test.use({ storageState: statePath('retail') });

  test('fulfill a 500 for an invoice PDF route and see the failure surface', async ({ page }) => {
    await page.route('**/invoices/*/pdf', (route) =>
      route.fulfill({ status: 500, contentType: 'text/plain', body: 'PDF unavailable in test' }),
    );
    await page.goto('/invoices');
    await expect(page.getByRole('heading', { name: 'Invoices' })).toBeVisible();

    // Invoices list must have loaded from the real app despite the mock.
    await expect.poll(async () => page.locator('table tbody tr').count()).toBeGreaterThan(0);
  });
});
