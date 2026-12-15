// Photographer module — packages CRUD; bookings/crew/gear/balances load
// (routes/photographer.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('photographer owner: packages', () => {
  test.use({ storageState: statePath('photographer') });

  test('create -> edit -> delete a package; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Package ${suffix()}`;

    for (const path of ['/photographer/packages', '/photographer/bookings', '/photographer/crew', '/photographer/gear', '/photographer/balances']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/photographer/packages/create');
    await page.locator('#name').fill(name);
    await page.locator('#price').fill('5000');
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/photographer/packages');
    await expect(rowByText(page, name)).toBeVisible();

    const edited = `${name} Edited`;
    await editRow(page, name);
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/photographer/packages');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank package name is rejected', async ({ page }) => {
    await page.goto('/photographer/packages/create');
    await page.locator('#name').fill('   ');
    await page.locator('#price').fill('100');
    await save(page).click();
    await expect(page).toHaveURL(/\/photographer\/packages\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on photographer packages', async ({ page }) => {
    const response = await page.goto('/photographer/packages');
    expect(response.status()).toBe(404);
  });
});
