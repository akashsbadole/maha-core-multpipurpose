import { test, expect } from '@playwright/test';
import { statePath, suffix } from '../fixtures.js';

test('tenant ticket appears in admin support; admin reply is visible to tenant', async ({ browser }) => {
  const subject = `E2E Admin Support ${suffix()}`;

  // Tenant side: file the ticket.
  const tenantCtx = await browser.newContext({ storageState: statePath('retail') });
  const tenantPage = await tenantCtx.newPage();
  await tenantPage.goto('/support/create');
  await tenantPage.getByLabel('Subject').fill(subject);
  await tenantPage.getByLabel('Message').fill('E2E admin support body.');
  await tenantPage.getByRole('button', { name: 'Send reply' }).click();
  await expect(tenantPage).toHaveURL(/\/support\/\d+$/);
  const ticketUrl = tenantPage.url().replace('/support/', '/admin/support/');
  await tenantCtx.close();

  // Admin side: open and reply.
  const adminCtx = await browser.newContext({ storageState: statePath('super-admin') });
  const adminPage = await adminCtx.newPage();
  await adminPage.goto('/admin/support');
  await expect(adminPage.locator('body')).toContainText(subject);
  await adminPage.goto(ticketUrl);
  await expect(adminPage.locator('body')).toContainText('E2E admin support body.');
  await adminPage.getByLabel('Send reply').fill('E2E admin reply text.');
  await adminPage.getByRole('button', { name: 'Send reply' }).click();
  await expect(adminPage.locator('body')).toContainText('E2E admin reply text.');
  await adminCtx.close();

  // Tenant sees the admin reply.
  const checkCtx = await browser.newContext({ storageState: statePath('retail') });
  const checkPage = await checkCtx.newPage();
  await checkPage.goto(ticketUrl.replace('/admin/support/', '/support/'));
  await expect(checkPage.locator('body')).toContainText('E2E admin reply text.');
  await checkCtx.close();
});
