// Element selectors. Priority enforced across the suite:
//   getByRole (accessible name) > getByLabel > getByPlaceholder/getByText
//   > scoped locator() CSS > data-testid (last resort, currently unused).
// Strict mode is on: ambiguous locators must be scoped, not .first()-ed
// away (the two documented exceptions are the repeated Login links).
import { test, expect } from '@playwright/test';
import { statePath } from './fixtures.js';

test('getByLabel / getByRole / scoped CSS on the login form', async ({ page }) => {
  await page.goto('/login');

  // Label-driven (views use <label for="...">).
  await expect(page.getByLabel('Mobile number')).toBeVisible();
  await page.getByLabel('Mobile number').fill('9000000001');
  await expect(page.getByLabel('Mobile number')).toHaveValue('9000000001');
  await page.getByLabel('Password', { exact: true }).fill('whatever-123');

  // Role-driven: the form submit button vs. the nav Login *link*.
  await expect(page.getByRole('button', { name: 'Login', exact: true })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Login', exact: true }).first()).toBeVisible();

  // Scoping to <main> removes the header/footer duplicates (strict mode).
  await page.locator('main').getByRole('link', { name: 'Register' }).click();
  await expect(page).toHaveURL(/\/register$/);

  // Scoped CSS fallback by id (unique, stable in this app's markup).
  await expect(page.locator('#business_name')).toBeVisible();
  await expect(page.locator('form input[name="phone"]')).toBeVisible();
});

test('getByPlaceholder on the landing module search', async ({ page }) => {
  await page.goto('/');
  const search = page.getByPlaceholder(/Search modules/);
  await expect(search).toBeVisible();
  await search.fill('gym');
  await expect(search).toHaveValue('gym');
});

test.describe('row-scoped selectors on the customers list', () => {
  test.use({ storageState: statePath('retail') });

  test('a row locator disambiguates repeated action buttons', async ({ page }) => {
    await page.goto('/parties');
    const row = page.locator('table tbody tr', { hasText: 'E2E Seed Customer' }).first();
    await expect(row).toBeVisible();
    // The heading link inside the seeded row works; the wider list is not
    // assumed to have exactly one such row across projects/reruns.
    await row.getByRole('link', { name: 'E2E Seed Customer' }).click();
    await expect(page).toHaveURL(/\/parties\/\d+$/);
    await expect(page.getByRole('heading', { name: 'E2E Seed Customer' })).toBeVisible();
  });
});
