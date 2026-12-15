import { test, expect } from '@playwright/test';
import { statePath, suffix } from '../fixtures.js';

test.use({ storageState: statePath('retail') });

test('create ticket -> reply -> close -> reopen', async ({ page }) => {
  const subject = `E2E Support ${suffix()}`;

  await page.goto('/support');
  await expect(page.getByRole('heading', { name: 'Support' })).toBeVisible();
  await page.getByRole('link', { name: 'New ticket' }).click();
  await page.getByLabel('Subject').fill(subject);
  await page.getByLabel('Message').fill('E2E support body text.');
  await page.getByRole('button', { name: 'Send reply' }).click();

  await expect(page).toHaveURL(/\/support\/\d+$/);
  await expect(page.locator('body')).toContainText(subject);
  await expect(page.locator('body')).toContainText('E2E support body text.');

  await page.getByLabel('Send reply').fill('E2E follow-up reply.');
  await page.getByRole('button', { name: 'Send reply' }).click();
  await expect(page.locator('body')).toContainText('E2E follow-up reply.');

  await page.getByRole('button', { name: 'Close ticket' }).click();
  await expect(page.locator('body')).toContainText('Closed');
  await page.getByRole('button', { name: 'Reopen ticket' }).click();
  await expect(page.getByRole('button', { name: 'Close ticket' })).toBeVisible();
});

test('validation: blank subject is rejected', async ({ page }) => {
  await page.goto('/support/create');
  await page.getByLabel('Subject').fill('   ');
  await page.getByLabel('Message').fill('E2E body without a subject.');
  await page.getByRole('button', { name: 'Send reply' }).click();
  await expect(page).toHaveURL(/\/support\/create$/);
  await expect(page.getByRole('alert').first()).toContainText(/required/i);
});
