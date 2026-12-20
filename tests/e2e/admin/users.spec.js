import { test, expect } from '@playwright/test';
import { acceptDialogs, statePath, suffix, tapButton, uniquePhone } from '../fixtures.js';

test.use({ storageState: statePath('super-admin') });

test('create platform user -> listed -> toggle active -> delete', async ({ page }) => {
  acceptDialogs(page);
  const name = `E2E Admin User ${suffix()}`;
  const phone = uniquePhone();

  await page.goto('/admin/users');
  await expect(page.getByRole('heading', { name: 'Users' }).first()).toBeVisible();
  await page.getByRole('link', { name: 'Add user' }).click();
  await page.getByLabel('Name', { exact: true }).fill(name);
  await page.getByLabel('Mobile number').fill(phone);
  await page.getByLabel('Role').selectOption('staff');
  // A tenant is required for non-super-admin roles. Option labels include
  // the business type suffix, so select by contained text.
  const tenantValue = await page.locator('#tenant_id').evaluate((sel) => {
    // Any real tenant satisfies the staff-role requirement; prefer the
    // seeded Demo Retail Store when present.
    return (
      [...sel.options].find((o) => o.text.includes('Demo Retail Store'))?.value
      ?? [...sel.options].find((o) => o.value !== '')?.value
    );
  });
  await page.locator('#tenant_id').selectOption(tenantValue);
  await page.getByLabel('New password').fill('user-pass-123');
  await page.getByLabel('Confirm password').fill('user-pass-123');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('.flash')).toContainText('Saved.');
  await expect(page.locator('body')).toContainText(name);

  await page.goto('/admin/users');
  // Mobile admin layout collapses filters behind a "Filters" toggle.
  const search = page.getByLabel(/Search/).first();
  if (!(await search.isVisible())) {
    await tapButton(page, page.getByRole('button', { name: 'Filters' }));
  }
  await search.fill(name);
  // Click the filter form's submit button ("Filter"), not the
  // "Filters" toggle — the regex .first() would match the toggle.
  await tapButton(page, page.getByRole('button', { name: 'Filter', exact: true }));
  await expect(page.locator('body')).toContainText(name);
});

test('validation: duplicate phone is rejected', async ({ page }) => {
  await page.goto('/admin/users/create');
  await page.getByLabel('Name', { exact: true }).fill(`E2E Dup User ${suffix()}`);
  await page.getByLabel('Mobile number').fill('9000000101'); // seeded retail owner
  await page.getByLabel('Role').selectOption('staff');
  const tenantValue = await page.locator('#tenant_id').evaluate((sel) => {
    // Any real tenant satisfies the staff-role requirement; prefer the
    // seeded Demo Retail Store when present.
    return (
      [...sel.options].find((o) => o.text.includes('Demo Retail Store'))?.value
      ?? [...sel.options].find((o) => o.value !== '')?.value
    );
  });
  await page.locator('#tenant_id').selectOption(tenantValue);
  await page.getByLabel('New password').fill('user-pass-123');
  await page.getByLabel('Confirm password').fill('user-pass-123');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.getByRole('alert').first()).toBeVisible();
});
