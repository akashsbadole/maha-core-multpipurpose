// Tailor module — workers CRUD; fabrics/profiles/wages/orders load
// (routes/tailor.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('tailor owner: workers', () => {
  test.use({ storageState: statePath('tailor') });

  test('create -> edit -> delete a worker; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Worker ${suffix()}`;

    for (const path of ['/tailor/workers', '/tailor/fabrics', '/tailor/profiles', '/tailor/wages', '/tailor/orders']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/tailor/workers/create');
    await page.locator('#name').fill(name);
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/tailor/workers');
    await expect(rowByText(page, name)).toBeVisible();

    const edited = `${name} Edited`;
    await editRow(page, name);
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/tailor/workers');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank worker name is rejected', async ({ page }) => {
    await page.goto('/tailor/workers/create');
    await page.locator('#name').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/tailor\/workers\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on tailor workers', async ({ page }) => {
    const response = await page.goto('/tailor/workers');
    expect(response.status()).toBe(404);
  });
});
