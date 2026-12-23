import { test, expect, type Page } from "@playwright/test";

test.beforeEach(async ({ page }) => {
  await page.goto("/login");
});

async function login(page: Page) {
  await page.fill('input[name="phone"]', "919000000101");
  await page.fill('input[name="password"]', "RetailOwner@123");
  await page.click('button[type="submit"]');
  await expect(page).toHaveURL(/\/dashboard/);
}

test("login page loads and shows demo hint", async ({ page }) => {
  await expect(page.locator("h2")).toContainText("Sign in");
  await expect(page.locator('input[name="phone"]')).toBeVisible();
  await expect(page.locator('input[name="password"]')).toBeVisible();
});

test("successful login redirects to dashboard", async ({ page }) => {
  await login(page);
  await expect(page.getByRole("heading", { name: "Dashboard" })).toBeVisible();
});

test("each vertical page loads after login", async ({ page }) => {
  await login(page);

  const verticals = [
    "/invoices",
    "/parties",
    "/items",
    "/payments",
    "/credit-notes",
    "/settings",
    "/audit",
    "/support",
    "/pharmacy",
    "/clinic",
    "/retail",
    "/recurring",
    "/reminders",
    "/coaching",
    "/gym",
    "/tailor",
    "/events",
    "/salon",
    "/agri",
    "/dairy",
    "/transport",
    "/builder",
    "/photographer",
    "/broker",
    "/driving-school",
    "/society",
  ];

  for (const path of verticals) {
    await page.goto(path);
    await expect(page.locator("body")).not.toContainText("Internal Server Error", { timeout: 5000 });
    await expect(page.locator("body")).not.toContainText("PrismaClientValidationError", { timeout: 5000 });
  }
});

test("parties create flow works", async ({ page }) => {
  await login(page);
  await page.goto("/parties");
  await page.fill('input[name="name"]', "E2E Test Party");
  await page.click('button:has-text("Add customer")');
  await page.goto("/parties");
  await expect(page.locator("td:has-text('E2E Test Party')").first()).toBeVisible({ timeout: 5000 });
});

test("invoices page loads and lists", async ({ page }) => {
  await login(page);
  await page.goto("/invoices");
  await expect(page.getByRole("heading", { name: "Invoices" })).toBeVisible();
});
