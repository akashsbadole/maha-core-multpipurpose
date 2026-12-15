// Society module — flats CRUD (routes/society.php). Template §6:
// index, create, edit, delete, validation, wrong-tenant-type denial.
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('society owner: flats', () => {
  test.use({ storageState: statePath('society') });

  test('create -> edit -> delete a flat', async ({ page }) => {
    acceptDialogs(page);
    const number = `E${suffix()}`.slice(0, 10);

    await page.goto('/society/flats');
    const res = page.url();
    expect(res).toContain('/society/flats');
    await page.getByRole('link', { name: /add flat|new flat/i }).first().click();
    await page.locator('#wing').fill('E2E');
    await page.locator('#number').fill(number);
    await page.locator('#area_sqft').fill('850');
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/society/flats');
    await expect(rowByText(page, number)).toBeVisible();

    const edited = `${number}X`;
    await editRow(page, number);
    await page.locator('#number').fill(edited);
    await submitAndWait(page);
    await page.goto('/society/flats');
    await expect(rowByText(page, edited)).toBeVisible();

    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank flat number is rejected', async ({ page }) => {
    await page.goto('/society/flats/create');
    await page.locator('#number').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/society\/flats\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on society flats', async ({ page }) => {
    const response = await page.goto('/society/flats');
    expect(response.status()).toBe(404);
  });
});
