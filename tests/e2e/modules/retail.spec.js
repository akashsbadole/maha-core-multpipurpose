// Retail module — items CRUD + bill/collections pages load
// (routes/retail.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('retail owner: items', () => {
  test.use({ storageState: statePath('retail') });

  test('create -> edit -> delete an item; bill + collections load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Item ${suffix()}`;

    for (const path of ['/retail/items', '/retail/bill', '/retail/bills', '/retail/collections']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/retail/items/create');
    await page.locator('#name').fill(name);
    await page.locator('#rate').fill('50');
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/retail/items');
    await expect(rowByText(page, name)).toBeVisible();

    const edited = `${name} Edited`;
    await editRow(page, name);
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/retail/items');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank item name is rejected', async ({ page }) => {
    await page.goto('/retail/items/create');
    await page.locator('#name').fill('   ');
    await page.locator('#rate').fill('50');
    await save(page).click();
    await expect(page).toHaveURL(/\/retail\/items\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('pharmacy') });

  test('pharmacy owner gets 404 on retail items', async ({ page }) => {
    const response = await page.goto('/retail/items');
    expect(response.status()).toBe(404);
  });
});
