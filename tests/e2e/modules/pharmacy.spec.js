// Pharmacy module — products CRUD + stock/alerts/refills pages load
// (routes/pharmacy.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('pharmacy owner: products', () => {
  test.use({ storageState: statePath('pharmacy') });

  test('create -> edit -> delete a product; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Medicine ${suffix()}`;

    for (const path of ['/pharmacy/products', '/pharmacy/stock', '/pharmacy/sales', '/pharmacy/alerts', '/pharmacy/refills']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/pharmacy/products/create');
    await page.locator('#name').fill(name);
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/pharmacy/products');
    await expect(rowByText(page, name)).toBeVisible();

    const edited = `${name} Edited`;
    await editRow(page, name);
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/pharmacy/products');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank medicine name is rejected', async ({ page }) => {
    await page.goto('/pharmacy/products/create');
    await page.locator('#name').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/pharmacy\/products\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on pharmacy products', async ({ page }) => {
    const response = await page.goto('/pharmacy/products');
    expect(response.status()).toBe(404);
  });
});
