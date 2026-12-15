// Clinic module — patients CRUD, today board + reminders load
// (routes/clinic.php). Template §6.
import { test, expect } from '@playwright/test';
import { acceptDialogs, rowByText, statePath, submitAndWait, suffix, uniquePhone } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('clinic owner: patients', () => {
  test.use({ storageState: statePath('clinic') });

  test('create -> edit -> delete a patient; today + reminders load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Patient ${suffix()}`;

    for (const path of ['/clinic/patients', '/clinic/today', '/clinic/reminders']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/clinic/patients/create');
    await page.locator('#name').fill(name);
    await page.locator('#phone').fill(uniquePhone());
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/clinic/patients');
    await expect(rowByText(page, name)).toBeVisible();

    // Patients edit/delete live on the show page (not the index row).
    const edited = `${name} Edited`;
    await rowByText(page, name).getByRole('link', { name }).click();
    await expect(page).toHaveURL(/\/clinic\/patients\/\d+$/);
    await page.getByRole('link', { name: 'Edit customer' }).click();
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/clinic/patients');
    await expect(rowByText(page, edited)).toBeVisible();
    await rowByText(page, edited).getByRole('link', { name: edited }).click();
    await page.getByRole('button', { name: /delete patient/i }).click();
    await expect(page).toHaveURL(/\/clinic\/patients$/);

    await page.goto('/clinic/patients');
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank patient name is rejected', async ({ page }) => {
    await page.goto('/clinic/patients/create');
    await page.locator('#name').fill('   ');
    await save(page).click();
    await expect(page).toHaveURL(/\/clinic\/patients\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on clinic patients', async ({ page }) => {
    const response = await page.goto('/clinic/patients');
    expect(response.status()).toBe(404);
  });
});
