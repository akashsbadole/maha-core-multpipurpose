// Shared Playwright helpers + the E2E credential map.
//
// Credentials come from database/seeders/RoleSeeder.php (invoked by
// E2ESeeder). Phones are seeded in 91-form; the login form expects the
// 10-digit local form, so `phone10` below strips the country code.
//
// storageState files in .auth/ are minted once per run by global-setup.js
// (see make-session.php for why that is not a UI login per role).

import { expect } from '@playwright/test';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const authDir = path.join(path.dirname(fileURLToPath(import.meta.url)), '.auth');

const owner = (phone91, password) => ({ phone91, phone10: phone91.slice(2), password });

export const ROLES = {
  'super-admin': owner('919000000900', 'SuperAdmin@123'),
  retail: owner('919000000101', 'RetailOwner@123'),
  society: owner('919000000201', 'SocietyOwner@123'),
  pharmacy: owner('919000000301', 'PharmacyOwner@123'),
  clinic: owner('919000000401', 'ClinicOwner@123'),
  other: owner('919000000501', 'OtherOwner@123'),
  coaching: owner('919000000601', 'CoachingOwner@123'),
  gym: owner('919000000701', 'GymOwner@123'),
  events: owner('919000000801', 'EventsOwner@123'),
  tailor: owner('919000001001', 'TailorOwner@123'),
  salon: owner('919000001101', 'SalonOwner@123'),
  agri: owner('919000001201', 'AgriOwner@123'),
  dairy: owner('919000001301', 'DairyOwner@123'),
  transport: owner('919000001401', 'TransportOwner@123'),
  builder: owner('919000001501', 'BuilderOwner@123'),
  photographer: owner('919000001601', 'PhotographerOwner@123'),
  broker: owner('919000001701', 'BrokerOwner@123'),
  'driving-school': owner('919000001801', 'DrivingOwner@123'),
  'retail-staff': owner('919000000102', 'RetailStaff@123'),
  'retail-viewer': owner('919000000103', 'RetailViewer@123'),
  // Dedicated throwaway account (created by E2ESeeder) whose minted
  // session is destroyed by the logout spec — never share it elsewhere.
  'logout-user': owner('919000009990', 'Logout@1234'),
};

export const statePath = (role) => path.join(authDir, `${role}.json`);

/** Random suffix so parallel-ish/repeat runs never collide on unique fields. */
export const suffix = () => Math.random().toString(36).slice(2, 8);

/** A fresh 10-digit Indian mobile number (98-prefix) unique per call. */
export const uniquePhone = () =>
  '98' + String(Math.floor(10000000 + Math.random() * 89999999)).slice(0, 8);

/** Real UI login (used by auth.spec.js and global-setup-independent specs). */
export async function uiLogin(page, role) {
  const creds = ROLES[role];
  await page.goto('/login');
  await page.getByLabel('Mobile number').fill(creds.phone10);
  await page.getByLabel('Password', { exact: true }).fill(creds.password);
  await page.getByRole('button', { name: 'Login' }).click();
}

/**
 * Auto-accept native confirm() dialogs (party delete, invoice void, ...).
 * Playwright auto-dismisses dialogs by default, which would cancel deletes;
 * register this helper before clicking any destructive button.
 */
export function acceptDialogs(page) {
  page.on('dialog', (dialog) => dialog.accept());
}

/** Assert a Laravel flash/error block is visible and contains text. */
export async function expectFlash(page, text) {
  await expect(page.locator('.flash')).toContainText(text);
}

/** Assert the Laravel validation error summary / inline alert shows text. */
export async function expectValidationError(page, text) {
  await expect(page.getByRole('alert')).toContainText(text);
}

/**
 * Click a button/link, falling back to keyboard activation when sticky
 * headers/table chrome intercept the pointer at mobile widths (the
 * element is visible and enabled; its center point is simply covered).
 * Keyboard Enter on a focused submit button still submits the form.
 */
export async function tapButton(page, locator) {
  try {
    await locator.click({ timeout: 2_500 });
  } catch {
    await locator.focus();
    await page.keyboard.press('Enter');
  }
}

/**
 * Click Save and wait until the browser leaves the form page.
 * A bare click + immediate goto() can cancel the in-flight POST on
 * slower engines (WebKit vs the single-threaded PHP server), losing
 * the edit/create/import that was about to land.
 */
export async function submitAndWait(page) {
  await tapButton(page, page.getByRole('button', { name: /save/i }).first());
  await expect(page).not.toHaveURL(/\/create$|\/edit$|\/import$/);
}

/** First table row containing text (module indexes are tables). */
export const rowByText = (page, text) => page.locator('tr', { hasText: text }).first();

/** Click the edit link/button inside a row identified by its text. */
export async function editRow(page, text) {
  const row = rowByText(page, text);
  await row.getByRole('link', { name: /edit/i }).or(row.getByRole('button', { name: /edit/i })).first().click();
}

/** Click the delete/remove button inside a row identified by its text. */
export async function deleteRow(page, text) {
  const row = rowByText(page, text);
  await row.getByRole('button', { name: /delete|remove/i }).or(row.getByRole('link', { name: /delete|remove/i })).first().click();
}

/** Create a customer via the real form. Returns the party show URL. */
export async function createParty(page, { name, phone = uniquePhone() }) {
  await page.goto('/parties/create');
  await page.getByLabel('Name', { exact: true }).fill(name);
  await page.getByLabel('Mobile number').fill(phone);
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page).toHaveURL(/\/parties\/\d+$/);
  return page.url();
}

/**
 * Create an invoice via the real form (assumes a customer with this exact
 * name exists in the select). Lands on the invoice show page.
 */
export async function createInvoice(
  page,
  { customer, description = 'E2E goods', qty = '1', rate = '100', gst = '0', dueInDays = 15 },
) {
  await page.goto('/invoices/create');
  await page.getByLabel('Customer').selectOption({ label: customer });
  const issue = page.getByLabel('Invoice date');
  const issueVal = await issue.inputValue();
  if (dueInDays !== null) {
    const due = new Date(Date.now() + dueInDays * 86_400_000).toISOString().slice(0, 10);
    await page.getByLabel('Due date').fill(due);
    void issueVal;
  }
  await page.getByLabel(/Item \/ service description 1/).fill(description);
  await page.getByLabel(/Quantity 1/).fill(qty);
  await page.getByLabel(/Rate \(₹\) 1/).fill(rate);
  await page.getByLabel(/GST rate 1/).selectOption(gst);
  await tapButton(page, page.getByRole('button', { name: 'Create invoice' }));
  await expect(page).toHaveURL(/\/invoices\/\d+$/);
  await expect(page.locator('.flash')).toContainText('Invoice created.');
  return page.url();
}
