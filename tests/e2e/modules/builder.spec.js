// Builder module — workers CRUD; projects/attendance/wages load
// (routes/builder.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('builder owner: workers', () => {
  test.use({ storageState: statePath('builder') });

  test('create -> edit -> delete a worker; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Builder Worker ${suffix()}`;

    for (const path of ['/builder', '/builder/projects', '/builder/workers', '/builder/attendance', '/builder/wages']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/builder/workers/create');
    await page.locator('#name').fill(name);
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/builder/workers');
    await expect(rowByText(page, name)).toBeVisible();

    const edited = `${name} Edited`;
    await editRow(page, name);
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/builder/workers');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank worker name is rejected', async ({ page }) => {
    await page.goto('/builder/workers/create');
    await page.locator('#name').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/builder\/workers\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on builder workers', async ({ page }) => {
    const response = await page.goto('/builder/workers');
    expect(response.status()).toBe(404);
  });
});
