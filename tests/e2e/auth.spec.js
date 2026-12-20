// Real UI authentication flows.
//
// POST /login and POST /register are throttle:6,1 per IP and every project
// shares 127.0.0.1, so POST-driving tests run on Chromium only (the other
// projects still prove the resulting session works via storageState specs
// in core/). Keep POST attempts in this file minimal: 3 total.
import { test, expect } from '@playwright/test';
import { ROLES, statePath, uniquePhone, suffix } from './fixtures.js';

const chromiumOnly = (testInfo) =>
  test.skip(testInfo.project.name !== 'chromium', 'POST auth flows: chromium only (throttle)');

test.describe('UI login', () => {
  test('valid credentials land on the dashboard', async ({ page }, testInfo) => {
    chromiumOnly(testInfo);
    await page.goto('/login');
    await expect(page.getByRole('heading', { name: 'Login' })).toBeVisible();
    await page.getByLabel('Mobile number').fill(ROLES.retail.phone10);
    await page.getByLabel('Password', { exact: true }).fill(ROLES.retail.password);
    await page.getByRole('button', { name: 'Login' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByRole('heading', { name: 'Today at a glance' })).toBeVisible();
  });

  test('wrong password shows the auth_failed message and aria-invalid', async ({ page }, testInfo) => {
    chromiumOnly(testInfo);
    await page.goto('/login');
    await page.getByLabel('Mobile number').fill(ROLES.retail.phone10);
    await page.getByLabel('Password', { exact: true }).fill('not-the-password');
    await page.getByRole('button', { name: 'Login' }).click();
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.locator('#phone-error')).toContainText('Mobile number or password is incorrect.');
    await expect(page.getByLabel('Mobile number')).toHaveAttribute('aria-invalid', 'true');
  });
});

test.describe('Register', () => {
  test('short phone is rejected with phone_invalid', async ({ page }, testInfo) => {
    chromiumOnly(testInfo);
    await page.goto('/register');
    await page.getByLabel('Business name').fill(`E2E Bad Phone ${suffix()}`);
    await page.getByLabel('Your name').fill('E2E Tester');
    await page.getByLabel('Mobile number').fill('12345');
    await page.getByLabel('Password', { exact: true }).fill('secret-pass-1');
    await page.getByLabel('Confirm password').fill('secret-pass-1');
    await page.getByRole('button', { name: 'Register' }).click();
    await expect(page).toHaveURL(/\/register$/);
    await expect(page.locator('#phone-error')).toContainText('valid 10-digit Indian mobile number');
  });

  test('valid registration creates a tenant and lands on the dashboard', async ({ page }, testInfo) => {
    chromiumOnly(testInfo);
    await page.goto('/register');
    await page.getByLabel('Business name').fill(`E2E Traders ${suffix()}`);
    await page.getByLabel('Business type').selectOption('retail');
    await page.getByLabel('Your name').fill('E2E Owner');
    await page.getByLabel('Mobile number').fill(uniquePhone());
    await page.getByLabel('Password', { exact: true }).fill('secret-pass-1');
    await page.getByLabel('Confirm password').fill('secret-pass-1');
    await page.getByRole('button', { name: 'Register' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByRole('heading', { name: 'Today at a glance' })).toBeVisible();
  });
});

test.describe('Session (storageState)', () => {
  // Logout destroys this throwaway session server-side, so a retry would
  // reuse a dead session id. No retries for this describe.
  test.describe.configure({ retries: 0 });
  test.use({ storageState: statePath('logout-user') });

  test('logout returns to the login page and kills the session', async ({ page }, testInfo) => {
    // The minted session is single-use: whichever project runs first
    // destroys it server-side, so later projects must not reuse it.
    test.skip(testInfo.project.name !== 'chromium', 'single-use minted session: chromium only');
    await page.goto('/dashboard');
    await page.getByRole('banner').getByRole('button', { name: 'Logout' }).click();
    await expect(page).toHaveURL(/\/login$/);
    // And the session is really gone: dashboard redirects to login again.
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
  });
});
