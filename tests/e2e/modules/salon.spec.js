// Salon module — services CRUD; board/staff/customers/packages/
// commission/jobcards/products load (routes/salon.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('salon owner: services', () => {
  test.use({ storageState: statePath('salon') });

  test('create -> edit -> delete a service; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Service ${suffix()}`;

    for (const path of ['/salon', '/salon/services', '/salon/staff', '/salon/customers', '/salon/packages', '/salon/commission', '/salon/jobcards', '/salon/products']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/salon/services/create');
    await page.locator('#name').fill(name);
    await page.locator('#price').fill('200');
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/salon/services');
    await expect(rowByText(page, name)).toBeVisible();

    const edited = `${name} Edited`;
    await editRow(page, name);
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/salon/services');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank service name is rejected', async ({ page }) => {
    await page.goto('/salon/services/create');
    await page.locator('#name').fill('   ');
    await page.locator('#price').fill('100');
    await save(page).click();
    await expect(page).toHaveURL(/\/salon\/services\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on salon services', async ({ page }) => {
    const response = await page.goto('/salon/services');
    expect(response.status()).toBe(404);
  });
});
