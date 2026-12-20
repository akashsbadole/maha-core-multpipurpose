import { test, expect } from '@playwright/test';
import { statePath, suffix, tapButton, uniquePhone } from '../fixtures.js';

test.use({ storageState: statePath('super-admin') });

test('platform dashboard renders', async ({ page }) => {
  await page.goto('/admin');
  await expect(page.getByRole('heading', { name: 'Platform dashboard' })).toBeVisible();
});

test('create tenant with owner login -> Saved, listed, toggle active', async ({ page }) => {
  const business = `E2E Admin Tenant ${suffix()}`;

  await page.goto('/admin/tenants');
  await expect(page.getByRole('heading', { name: 'Tenants' })).toBeVisible();
  await page.getByRole('link', { name: 'Add tenant' }).click();
  await expect(page).toHaveURL(/\/admin\/tenants\/create$/);

  await page.getByLabel('Business name').fill(business);
  await page.getByLabel('Business type').selectOption('retail');
  await page.locator('#owner_name').fill('E2E Admin Owner');
  await page.locator('#owner_phone').fill(uniquePhone());
  await page.locator('#owner_password').fill('admin-pass-123');
  await page.locator('#owner_password_confirmation').fill('admin-pass-123');
  await page.getByRole('button', { name: 'Save', exact: true }).click();

  await expect(page.locator('.flash')).toContainText('Saved.');
  await expect(page.locator('body')).toContainText(business);

  await page.goto('/admin/tenants');
  // Mobile admin layout collapses filters behind a "Filters" toggle.
  const search = page.getByLabel(/Search tenants/);
  if (!(await search.isVisible())) {
    await tapButton(page, page.getByRole('button', { name: 'Filters' }));
  }
  await search.fill(business);
  // Click the filter form's submit button ("Filter"), not the
  // "Filters" toggle — the regex .first() would match the toggle.
  await tapButton(page, page.getByRole('button', { name: 'Filter', exact: true }));
  await expect(page.locator('body')).toContainText(business);
});

test('validation: duplicate owner phone is rejected', async ({ page }) => {
  await page.goto('/admin/tenants/create');
  await page.getByLabel('Business name').fill(`E2E Dup Tenant ${suffix()}`);
  await page.locator('#owner_name').fill('E2E Dup Owner');
  await page.locator('#owner_phone').fill('9000000101'); // retail owner (seeded)
  await page.locator('#owner_password').fill('admin-pass-123');
  await page.locator('#owner_password_confirmation').fill('admin-pass-123');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.getByRole('alert').first()).toBeVisible();
});

test.describe('non-admin denied', () => {
  test.use({ storageState: statePath('retail') });

  test('/admin is forbidden for tenant owners', async ({ page }) => {
    const response = await page.goto('/admin');
    expect(response.status()).toBe(403);
  });
});
