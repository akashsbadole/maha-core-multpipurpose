// Dairy module — farmers create/delete (no edit route exists; n/a per
// template §6.3); collections/rates/cycles/passbook/shares/produce load.
// CSV bank-export download is proven in artifacts.spec.js.
// (routes/dairy.php)
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, rowByText, statePath, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('dairy owner: farmers', () => {
  test.use({ storageState: statePath('dairy') });

  test('create -> delete a farmer; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const code = `E2E${suffix()}`.toUpperCase();
    const name = `E2E Dairy Farmer ${suffix()}`;

    for (const path of ['/dairy', '/dairy/farmers', '/dairy/rates', '/dairy/cycles', '/dairy/passbook', '/dairy/shares', '/dairy/produce']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/dairy/farmers/create');
    await page.locator('#name').fill(name);
    await page.locator('#code').fill(code);
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/dairy/farmers');
    await expect(rowByText(page, code)).toBeVisible();
    await deleteRow(page, code);
    await expect(rowByText(page, code)).toHaveCount(0);
  });

  test('validation: blank code is rejected', async ({ page }) => {
    await page.goto('/dairy/farmers/create');
    await page.locator('#name').fill(`E2E No Code ${suffix()}`);
    await page.locator('#code').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/dairy\/farmers\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on dairy farmers', async ({ page }) => {
    const response = await page.goto('/dairy/farmers');
    expect(response.status()).toBe(404);
  });
});
