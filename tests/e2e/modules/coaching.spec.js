// Coaching module — batches CRUD; teachers/students/billing/attendance/
// tests/enquiries/notices load; student import form exists (upload path
// covered in the import test below). Template §6. (routes/coaching.php)
import { test, expect } from '@playwright/test';
import { acceptDialogs, deleteRow, editRow, rowByText, statePath, submitAndWait, suffix } from '../fixtures.js';

const save = (page) => page.getByRole('button', { name: /save/i }).first();

test.describe('coaching owner: batches', () => {
  test.use({ storageState: statePath('coaching') });

  test('create -> edit -> delete a batch; subpages load', async ({ page }) => {
    acceptDialogs(page);
    const name = `E2E Batch ${suffix()}`;

    for (const path of ['/coaching/batches', '/coaching/teachers', '/coaching/students', '/coaching/students/import', '/coaching/billing', '/coaching/attendance', '/coaching/tests', '/coaching/enquiries', '/coaching/notices']) {
      const res = await page.goto(path);
      expect(res.status(), path).toBe(200);
    }

    await page.goto('/coaching/batches/create');
    await page.locator('#name').fill(name);
    await page.locator('#fee').fill('500');
    await save(page).click();
    await expect(page).not.toHaveURL(/\/create$/);

    await page.goto('/coaching/batches');
    await expect(rowByText(page, name)).toBeVisible();

    const edited = `${name} Edited`;
    await editRow(page, name);
    await page.locator('#name').fill(edited);
    await submitAndWait(page);

    await page.goto('/coaching/batches');
    await expect(rowByText(page, edited)).toBeVisible();
    await deleteRow(page, edited);
    await expect(rowByText(page, edited)).toHaveCount(0);
  });

  test('validation: blank batch name is rejected', async ({ page }) => {
    await page.goto('/coaching/batches/create');
    await page.locator('#name').fill('   ');
    await page.locator('#fee').fill('500');
    await save(page).click();
    await expect(page).toHaveURL(/\/coaching\/batches\/create$/);
    await expect(page.getByRole('alert').first()).toContainText(/required/i);
  });

  test('student import: pasted rows create students', async ({ page }) => {
    // The import form is a paste-from-Excel textarea
    // (Name, GuardianMobile, Class, BatchName per line), not a file input.
    const student = `E2E Imported ${suffix()}`;
    await page.goto('/coaching/students/import');
    await page.locator('#rows').fill(`${student},9899999999,Std 5,E2E Batch`);
    await submitAndWait(page);
    await page.goto('/coaching/students');
    await expect(page.locator('body')).toContainText(student);
  });
});

test.describe('wrong tenant type denied', () => {
  test.use({ storageState: statePath('retail') });

  test('retail owner gets 404 on coaching batches', async ({ page }) => {
    const response = await page.goto('/coaching/batches');
    expect(response.status()).toBe(404);
  });
});
