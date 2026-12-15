// Transport module — vehicles CRUD; board/drivers/trips/LRs/maintenance
// pages load (routes/transport.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('transport owner: vehicles', () => {
  test.use({ storageState: statePath('transport') });

  test('create -> edit -> delete a vehicle; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const reg = `MH-E2E-${suffix()}`.slice(0, 20);

    for (const path of ['/transport', '/transport/vehicles', '/transport/drivers', '/transport/trips', '/transport/lrs', '/transport/maintenance', '/transport/pending', '/transport/alerts']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/transport/vehicles/create');
    await page.locator('#registration').fill(reg);
    await page.locator('#kind').fill('Tempo');
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/transport/vehicles');
    await expect(rowByText(page, reg)).toBeVisible();

    const edited = `${reg}X`;
    await editRow(page, reg);
    await page.locator('#registration').fill(edited);
    await submitAndWait(page);

    await page.goto('/transport/vehicles');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank registration is rejected', async ({ page }) => {
    await page.goto('/transport/vehicles/create');
    await page.locator('#registration').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/transport\/vehicles\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on transport vehicles', async ({ page }) => {
    const response = await page.goto('/transport/vehicles');
    expect(response.status()).toBe(404);
  });
});
