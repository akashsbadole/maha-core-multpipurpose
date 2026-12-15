// Agri module — farmers CRUD (a party must exist first; E2ESeeder seeds
// one in the agri tenant); sales/seasons/products/village/targets/
// advisories load (routes/agri.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('agri owner: farmers', () => {
  test.use({ storageState: statePath('agri') });

  test('create -> edit -> delete a farmer profile; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const village = `E2E Village ${suffix()}`;

    for (const path of ['/agri', '/agri/farmers', '/agri/products', '/agri/seasons', '/agri/village', '/agri/targets', '/agri/advisories']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/agri/farmers/create');
    await page.locator('#party_id').selectOption({ label: 'E2E Agri Farmer Party' });
    await page.locator('#village').fill(village);
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/agri/farmers');
    await expect(rowByText(page, village)).toBeVisible();

    const edited = `${village} Edited`;
    await editRow(page, village);
    await page.locator('#village').fill(edited);
    await submitAndWait(page);

    await page.goto('/agri/farmers');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank village is rejected', async ({ page }) => {
    await page.goto('/agri/farmers/create');
    await page.locator('#party_id').selectOption({ label: 'E2E Agri Farmer Party' });
    await page.locator('#village').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/agri\/farmers\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on agri farmers', async ({ page }) => {
    const response = await page.goto('/agri/farmers');
    expect(response.status()).toBe(404);
  });
});
