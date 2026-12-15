// Broker module — properties CRUD; leads/followups/visits/deals/
// rentals/import load (routes/broker.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('broker owner: properties', () => {
  test.use({ storageState: statePath('broker') });

  test('create -> edit -> delete a property; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const title = `E2E Property ${suffix()}`;

    for (const path of ['/broker', '/broker/leads', '/broker/properties', '/broker/visits', '/broker/deals', '/broker/rentals', '/broker/leads/import']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/broker/properties/create');
    await page.locator('#title').fill(title);
    await page.locator('#owner_name').fill('E2E Broker Owner');
    await page.locator('#price').fill('5000000');
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/broker/properties');
    await expect(rowByText(page, title)).toBeVisible();

    const edited = `${title} Edited`;
    await editRow(page, title);
    await page.locator('#title').fill(edited);
    await submitAndWait(page);

    await page.goto('/broker/properties');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank title is rejected', async ({ page }) => {
    await page.goto('/broker/properties/create');
    await page.locator('#title').fill('   ');
    await page.locator('#owner_name').fill('E2E Broker Owner');
    await page.locator('#price').fill('100');
    await save(page).click();
    await expect(page).toHaveURL(/\/broker\/properties\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on broker properties', async ({ page }) => {
    const response = await page.goto('/broker/properties');
    expect(response.status()).toBe(404);
  });
});
