# Playwright E2E Test Plan — maha-core

## Goal

Prove and cover every core Playwright capability (browser launch, navigation, selectors,
assertions, network interception, screenshots, video, headless mode, artifacts, debugging)
with a production-oriented E2E suite for **all maha-core modules**: core billing
(auth, dashboard, parties, invoices, payments, reminders, settings, staff, summary,
support, catalogue, PDF/share) + super-admin + the 15 tenant modules (society, pharmacy,
retail, clinic, photographer, transport, tailor, coaching, gym, events, salon, broker,
agri, dairy, builder). PHPUnit (`tests/Feature`, ~40 files) remains the fast unit for
business rules; Playwright covers real-browser behaviour PHPUnit cannot: rendering,
forms, navigation/redirects, downloads, dialogs, locale, network.

## Locked decisions (from planning interview)

| # | Decision | Choice |
|---|---|---|
| 1 | Scope | **Full E2E, all modules, deep everywhere** — full CRUD + permission + validation error paths per module, mirroring each `tests/Feature/*ModuleTest.php` + `*RemainingTest.php` / `*CrudTest.php` as the spec source of truth |
| 2 | Environment | **Isolated `database/e2e.sqlite`** served by Playwright `webServer` (`php artisan serve`, fixed port 8000), `APP_ENV=testing`, fresh migrate+seed per run. Never touches the dev database |
| 3 | Language | **Plain JavaScript (ESM)** — `playwright.config.js`, `*.spec.js`. No TypeScript toolchain (repo is ESM: `"type":"module"`, Vite JS) |
| 4 | Auth | **`storageState` per role** — dedicated E2E seeder creates one owner per tenant type + super-admin (+ restricted staff); global setup logs each in once via real UI and saves state. Real UI login tested in 1–2 specs only (login is `throttle:6,1`, `routes/web.php:28,30` — UI login per test would flake) |
| 5 | Browser matrix | **Full matrix, 5 projects**: desktop Chromium/Firefox/WebKit + Mobile Chrome (Pixel 7) + Mobile Safari (iPhone) |
| 6 | CI | **Local only for v1** — config must be CI-ready (env-driven, artifacts, retries, sharding-ready). GitHub Actions workflow is a documented follow-up (§9), not created in v1 |

## Verified context (inspected, not assumed)

- Laravel 12 / PHP ^8.2 (`composer.json`), Vite 6 + Tailwind 4, server-rendered Blade.
  **No `@vite` directives in views** — assets are static (`public/css/app.css`), so E2E
  needs **no `npm run build`**.
- No Playwright anywhere: no `playwright.config.*`, no `tests/e2e`, no `@playwright/test`
  in `package.json`, no `.github/` CI.
- `package.json` scripts: only `build`, `dev` (Vite). Node/npm versions assumed current LTS — implementer confirms with `node -v && npm -v` as step 1.
- PHPUnit uses SQLite `:memory:` (`phpunit.xml:25-26`) — impossible behind a real HTTP
  server, hence the dedicated `e2e.sqlite` file.
- Forms are classic full-page POSTs (Blade + `@csrf`); JS is minimal
  (`resources/js/bootstrap.js` only exposes axios; no fetch/XHR in views). Network tests
  therefore target route interception + `waitForResponse` on form posts, not JSON APIs.
- Views have good accessibility hooks and **no `data-testid` anywhere**: `<label for=…>`
  on inputs (e.g. `resources/views/auth/login.blade.php:7-12`), descriptive `aria-label`s
  (`Save :name`, `Edit :name`, `Delete :name` in `lang/en/messages.php:213-250`).
- **Locale trap**: default `APP_LOCALE=mr` (`.env.example:8`). E2E pins `APP_LOCALE=en`
  so English accessible names work (`Mobile number`, `Password` — `lang/en/messages.php:13-14`);
  one dedicated spec covers the mr/hi switch.
- `DemoSeeder` is local-only and seeds a single retail tenant
  (`9999999999`/`password123`, random slug) — unusable for tests; a dedicated
  `E2ESeeder` is required. `DatabaseSeeder` is an intentional production no-op.
- Module routes live in `routes/{society,pharmacy,retail,clinic,photographer,transport,
  tailor,coaching,gym,events,salon,broker,agri,dairy,builder,admin}.php`, each gated by
  `auth` + `tenant` + module middleware + `permission:*` (e.g. `routes/pharmacy.php:11`).

## Risks / constraints the implementer must respect

1. **Deep-everywhere × 5-browser matrix is the dominant cost.** Sequence by module
   (core first, then one template module, then roll out). Gate each phase green on
   Chromium before widening the matrix; do not debug 5 browsers at once.
2. **Shared SQLite file + parallel workers = lock contention / cross-test coupling.**
   v1: `workers: 1`, `fullyParallel: false`. Every mutation test creates uniquely-named
   entities (random suffix) and never assumes an empty DB or test order. Revisit
   parallelism only after measuring; candidate: per-worker DB files later.
3. **Screenshot baselines are OS-specific.** Local Windows baselines will churn when
   Linux CI is added — regenerate then; keep visual tests to a few stable pages in v1.
4. No `waitForTimeout`/`sleep` anywhere; web-first assertions only.
5. Secrets: seed credentials live only in the seeder + generated `.auth/*.json`
   (gitignored); never commit `e2e.sqlite`, reports, or traces.

## Target structure

```
playwright.config.js
tests/e2e/
  global-setup.js            # migrate:fresh + seed e2e.sqlite, then capture storageState per role
  fixtures.js                # shared helpers: unique suffix, loginState(role), dialog auto-accept helper
  auth.spec.js               # capability proof: UI login (ok/fail), register, guest gating, logout
  navigation.spec.js         # goto/redirects/back-forward/reload, locale switch mr/hi/en
  selectors.spec.js          # getByRole/Label/Text/Placeholder, locator filters, strict mode
  assertions.spec.js         # web-first expects, soft asserts, expect.poll, aria-snapshot where useful
  network.spec.js            # route fulfill/abort/continue, waitForResponse, request inspection
  artifacts.spec.js          # screenshot + toHaveScreenshot, fullPage, download (PDF), popup/new tab
  core/
    dashboard.spec.js  parties.spec.js  invoices.spec.js  payments.spec.js
    reminders.spec.js  settings.spec.js  staff.spec.js     summary.spec.js
    catalogue.spec.js  support.spec.js  pdf-share.spec.js
  admin/
    tenants.spec.js  users.spec.js  support.spec.js  errors.spec.js
  modules/
    society.spec.js pharmacy.spec.js retail.spec.js clinic.spec.js
    photographer.spec.js transport.spec.js tailor.spec.js coaching.spec.js
    gym.spec.js events.spec.js salon.spec.js broker.spec.js
    agri.spec.js dairy.spec.js builder.spec.js
database/seeders/E2ESeeder.php   # one tenant+owner per business_type, super-admin, restricted staff
test-results/  playwright-report/  tests/e2e/.auth/*.json   # all gitignored
```

## Implementation steps (ordered)

### 1. Install & verify toolchain
```powershell
node -v; npm -v; php -v
npm install -D @playwright/test
npx playwright install --with-deps chromium firefox webkit   # all engines for the 5 projects
```
Add scripts to `package.json`: `"test:e2e": "playwright test"`,
`"test:e2e:ui": "playwright test --ui"`, `"test:e2e:headed": "playwright test --headed"`.
Append to `.gitignore`: `test-results/`, `playwright-report/`, `tests/e2e/.auth/`,
`database/e2e.sqlite`, `/blob-report/`, `playwright/.cache/`.

### 2. `playwright.config.js` (ESM) — the single source of config

```js
// @ts-check
import { defineConfig, devices } from '@playwright/test';

const PORT = process.env.PW_PORT ?? 8000;
const baseURL = process.env.PW_BASE_URL ?? `http://127.0.0.1:${PORT}`;

export default defineConfig({
  testDir: './tests/e2e',
  globalSetup: './tests/e2e/global-setup.js',
  timeout: 30_000,
  expect: { timeout: 5_000 },
  fullyParallel: false,          // shared e2e.sqlite — see Risks
  workers: 1,
  retries: process.env.CI ? 2 : 1,
  reporter: process.env.CI ? [['html', { open: 'never' }], ['list']] : 'list',
  use: {
    baseURL,
    locale: 'en-IN',
    timezoneId: 'Asia/Kolkata',
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },
  projects: [
    { name: 'chromium',     use: { browserName: 'chromium' } },
    { name: 'firefox',      use: { browserName: 'firefox' } },
    { name: 'webkit',       use: { browserName: 'webkit' } },
    { name: 'mobile-chrome', use: { ...devices['Pixel 7'] } },
    { name: 'mobile-safari', use: { ...devices['iPhone 14'] } },
  ],
  webServer: {
    command: `php artisan serve --host=127.0.0.1 --port=${PORT}`,
    url: baseURL,
    reuseExistingServer: !process.env.CI,
    timeout: 60_000,
    env: {
      APP_ENV: 'testing',
      APP_LOCALE: 'en',               // pin English accessible names (default is mr)
      APP_DEBUG: 'true',
      DB_CONNECTION: 'sqlite',
      DB_DATABASE: 'database/e2e.sqlite',
      SESSION_DRIVER: 'array',        // mirrors phpunit.xml; per-process is fine for serve
      CACHE_STORE: 'array',
      QUEUE_CONNECTION: 'sync',
      MAIL_MAILER: 'array',
      PHP_CLI_SERVER_WORKERS: '4',
    },
  },
});
```
Notes: `reuseExistingServer: true` locally would silently test a stale Laragon server on
port 8000 with the **dev** DB — the guard is: global-setup always migrates/seeds
`e2e.sqlite` itself, and implementer sets `PW_PORT` to a free port if 8000 is taken.
Headless is the default (`headless: true` implicit); `--headed` / `--debug` / `--ui`
override per run (§7) — no config change needed.

### 3. `database/seeders/E2ESeeder.php` + `tests/e2e/global-setup.js` (DB + auth states)

Seeder (guarded: refuses unless `APP_ENV` is `testing` or `local` **and** DB file is
`e2e.sqlite`):
- Super-admin user (role used by `routes/admin.php`).
- One tenant per `business_type` — society, pharmacy, retail, clinic, photographer,
  transport, tailor, coaching, gym, events, salon, broker, agri, dairy, builder —
  each with an owner (`role=owner`, full permissions via existing role seeding,
  cf. `RoleSeeder.php`). Fixed deterministic phones, e.g. `98${typeIndex}000001`,
  password `password123` — test-only credentials, never reused elsewhere.
- One restricted staff user on the retail tenant (no `parties.delete` etc.) for
  permission-denied specs.
- A few named fixtures per tenant via existing services where cheap
  (e.g. payment/party for retail, mirroring `DemoSeeder.php:30-45` under `TenantContext`).

`global-setup.js`: (a) `execFileSync('php', ['artisan','migrate:fresh','--seed',
'--class=E2ESeeder'], { env: <same env as webServer> })`; (b) launch Chromium, for each
role: `goto('/login')`, fill by label, submit, `expect(page).toHaveURL(/dashboard|admin/)`,
`context.storageState({ path: tests/e2e/.auth/<role>.json })`. Specs opt in with
`test.use({ storageState: 'tests/e2e/.auth/pharmacy-owner.json' })` at `describe` level.
Auth-state generation itself must not run under the mobile projects (global setup is
browser-project-independent — generate once with desktop Chromium).

### 4. Capability-proof specs (one file per Playwright feature, against real pages)

Write these first; they double as the runnable documentation for steps 5–7.

**`navigation.spec.js`** — launch/goto/redirects:
```js
import { test, expect } from '@playwright/test';

test('guest is redirected from /dashboard to /login', async ({ page }) => {
  await page.goto('/dashboard');
  await expect(page).toHaveURL(/\/login$/);
  await expect(page.getByRole('heading', { name: 'Login' })).toBeVisible();
});

test('landing → login → register links and locale switch', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('link', { name: 'Login' }).first().click();
  await expect(page).toHaveURL(/\/login$/);
  await page.reload();
  await expect(page.getByLabel('Mobile number')).toBeVisible();
});
```

**`selectors.spec.js`** — selector priority policy (enforce in all later specs):
1. `getByRole(role, { name })` (exact name where aria-labels exist, e.g. `Delete :name` —
   disambiguates repeated row buttons), 2. `getByLabel(text)` (views use `<label for>`),
3. `getByPlaceholder`/`getByText` only when no label/role, 4. CSS `locator()` as last
resort (e.g. rows/cards), 5. `data-testid` **only** where 1–4 cannot uniquely identify
(an element is added then, single-attribute, no logic in tests). Never XPath, never
text-index hacks like `nth()` unless scoped inside a row locator:
```js
const row = page.getByRole('row', { name: /Patil Stores/ });
await row.getByRole('button', { name: /Delete/ }).click();
```
`strict` mode violations (multiple matches) are failures to fix in the selector, not
papered over with `.first()` — except known duplicates (nav `Login` link/button).

**`auth.spec.js`** — the only place UI login runs: valid login → dashboard URL + heading;
invalid password → `Mobile number or password is incorrect.` (`role=alert`, no throttle
risk: ≤3 failed attempts); validation (empty/short phone → `phone_invalid` message);
register happy path with unique phone → auto-redirect to dashboard; logout returns to
`/`. Keep total login attempts per run low (< 6/min per IP — all tests share 127.0.0.1).

**`assertions.spec.js`** — web-first assertions only:
```js
await expect(page).toHaveTitle(/Login/);
await expect(page.getByLabel('Mobile number')).toHaveValue('');
await expect(page.getByRole('alert')).toHaveText(/incorrect/i);
await expect.soft(page.getByRole('link', { name: 'Register' })).toBeVisible();
await expect.poll(async () => page.getByRole('row').count()).toBeGreaterThan(0);
```
Include one `page.keyboard.press('Tab')` + focus assertion and one
`toHaveAttribute('aria-invalid', 'true')` after a failed submit (views already emit these).

**`network.spec.js`** — interception on real form flows (app has no JSON API; axios is
loaded but unused — note this in a header comment, don't invent API tests):
```js
// A) Observe a real POST response
const [resp] = await Promise.all([
  page.waitForResponse(r => r.url().endsWith('/login') && r.request().method() === 'POST'),
  page.getByRole('button', { name: 'Login' }).click(),
]);
expect(resp.status()).toBe(302);

// B) Fulfill a mocked failure for an asset/document request
await page.route('**/invoices/*/pdf', route => route.fulfill({
  status: 500, contentType: 'text/plain', body: 'PDF unavailable in test',
}));
await page.goto('/invoices');
await expect(page.getByText('PDF unavailable in test')).toBeVisible();

// C) Abort external/third-party noise so tests never depend on the network
await page.route(/^https?:\/\/(?!127\.0\.0\.1)/, route => route.abort());
```
Plus: assert outgoing form data contains `_token` (CSRF) via
`request.postData()` in a `waitForRequest` handler; `route.continue()` passthrough case.

**`artifacts.spec.js`** — screenshots, video, downloads, popups:
```js
await page.goto('/login');
await page.screenshot({ path: 'test-results/manual/login.png', fullPage: true });
await expect(page).toHaveScreenshot('login.png', { maxDiffPixels: 100 }); // baselines committed

const [download] = await Promise.all([
  page.waitForEvent('download'),
  page.getByRole('link', { name: 'Download PDF' }).click(),
]);
expect((await download.suggestedFilename())).toMatch(/\.pdf$/);
```
Video/trace are config-driven (§2: `video: 'retain-on-failure'`, `trace: 'on-first-retry'`)
— demonstrate by one intentionally-failing-then-fixed local run and verifying
`test-results/<test>/video.webm` + `trace.zip` exist; document `npx playwright show-trace
test-results/.../trace.zip`. Also: `page.on('dialog', d => d.accept())` for the
`party_delete_confirm`/`void_confirm` flows (verify per-view whether it's native
`confirm()` — if it's inline JS, click through instead and note it), and a
`waitForEvent('popup')` case for the signed share link (`/s/...`, `routes/web.php:174-178`)
if it opens a new tab.

### 5. Core specs (deep) — `tests/e2e/core/`

Per flow: happy-path CRUD via UI, validation errors (assert `role=alert` text +
`aria-invalid`), permission-denied (restricted staff sees no button / gets 403 page),
and tenant isolation (retail owner cannot open another tenant's party URL → 404,
mirroring `CoreFlowTest.php:101-116`). Flows & anchor routes:
- **dashboard** (`/dashboard`): totals headings render; guest redirect covered in §4.
- **parties**: create (unique name/phone per test) → appears in list → show/ledger →
  edit → delete; delete-blocked case when invoices exist (`party_delete_blocked`).
- **invoices**: create with 2 lines incl. GST → totals/`INV/…` number visible → edit
  restrictions on paid invoice → void (dialog) → credit note create + over-amount error.
+ GST hardening (follow-up): assert both GST modes through the UI — exclusive 18% slab
+   (qty 1 × 1000 → tax 180.00, total 1180.00) and inclusive mode (tax_inclusive ticked,
+   qty 1 × MRP 118 → amount 100.00, tax 18.00, total 118.00) — proving slabs, inclusive
+   math, and persisted totals survive POST → store → show.
- **payments**: record against party → oldest-first allocation reflected in invoice
  status on list; edit/delete payment reverses allocation.
- **reminders**: list loads; send-reminder opens WhatsApp URL in popup (assert popup URL
  contains `wa.me`, never actually sends — `page.route` abort external already guards).
- **settings/staff/summary/support/catalogue**: index loads for owner, create/edit happy
  path for staff + catalogue entry (publish toggle), password change form validation,
  summary requires `reports.summary` permission (403 for restricted staff).
- **pdf-share**: PDF download event (above), share-link page loads without login when
  given a seeded signed URL — generate the URL in the seeder fixture or via a same-origin
  `request` fixture; assert content, not the signature algorithm.

Page-object decision: thin helpers in `fixtures.js` (login-state paths, `uniqueSuffix()`,
`fillLogin(page, roleCreds)`) — **no Page Object classes in v1**; specs stay linear and
readable. Revisit only if a module's spec exceeds ~250 lines due to repeated blocks.

### 6. Module specs (deep, templated roll-out) — `tests/e2e/modules/`

For each of the 15 modules, translate its PHPUnit Feature test(s) into one spec file
using the same template (this is the bulk of the work — implementer works module by
module, core first):
1. Owner of that tenant type: index loads, seeded/created entity visible.
2. Create happy path (unique entity per test) → success flash + appears in index/show.
3. Edit happy path → updated value visible.
4. Delete (where the module has delete) incl. any JS confirm dialog.
5. Validation: submit empty/invalid required field → `role=alert` message, no redirect away.
6. Permission: restricted staff (or a different tenant-type owner) is denied (403 or
   not-found, matching that module's middleware, e.g. `EnsurePharmacy`).
7. Cross-tenant: owner of tenant A cannot open tenant B's entity URL (404).
Module map (routes file → spec): society, pharmacy (`/pharmacy/products|stock|sales|alerts|refills`),
retail, clinic, photographer, transport, tailor, coaching (incl. student **import**
upload via `setInputFiles` if the form accepts a file — verify in view), gym, events,
salon, broker, agri, dairy, builder. Where a module has no delete/validation surface,
record "n/a — <reason>" in the spec header instead of inventing cases.

### 7. Headless / headed / debugging (document in `tests/e2e/README.md` created by implementer)

```powershell
npm run test:e2e                                   # headless, all 5 projects
npx playwright test tests/e2e/auth.spec.js --project=chromium
npm run test:e2e:headed                            # headed Chromium, visible browser
npx playwright test --ui                           # UI mode: timeline, watch, pick locators
npx playwright test --debug                        # headed + inspector, step through
$env:PWDEBUG='console'; npm run test:e2e           # console debug API in specs
npx playwright show-report                         # HTML report from playwright-report/
npx playwright codegen http://127.0.0.1:8000/login # recorder (generate drafts, then hand-fix selectors to §4 policy)
```
`slowMo` only via a local `--headed` run (`use: { launchOptions: { slowMo: 100 } }` override
in a scratch config) — never committed enabled.

### 8. Visual regression (bounded)

`toHaveScreenshot` only for stable, seeded pages: `/` landing, `/login`, `/register`,
dashboard (owner). Rules: baselines generated with `--update-snapshots` on the dev
machine and committed; per-project baselines expected (5 projects → suffixes); mask
dynamic regions (dates, balances) with `mask: [page.getByText(/₹[0-9,]+/)]`-style
locators or avoid pages with live totals in v1; `maxDiffPixels` small (50–200).
Everything else uses DOM assertions, not pixels.

### 9. CI/CD — ready now, enabled later (deferred by decision #6)

v1 deliverable is CI-*ready* config only (env-driven ports/retries/reporter in §2, no
`process.env.CI`-only behaviour locally). When the suite is green locally, drop in
`.github/workflows/playwright.yml` (not created in v1):
```yaml
name: Playwright E2E
on: [push, pull_request]
jobs:
  e2e:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with: { node-version: 20, cache: npm }
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.2', extensions: sqlite3 }
      - run: composer install --no-interaction --prefer-dist
      - run: npm ci
      - run: npx playwright install --with-deps chromium firefox webkit
      - run: npx playwright test --shard=${{ matrix.shard }}/${{ strategy.job-total }}
        strategy: { fail-fast: false, matrix: { shard: [1, 2, 3, 4] } }
      - uses: actions/upload-artifact@v4
        if: ${{ !cancelled() }}
        with:
          name: playwright-report-${{ matrix.shard }}
          path: [playwright-report/, test-results/]
          retention-days: 14
```
Follow-ups at CI time: regenerate screenshot baselines on Linux, cache
`~/.cache/ms-playwright`, consider `workers` > 1 only after per-shard DB isolation
(each shard already gets a fresh VM + fresh `e2e.sqlite` via global-setup — sharding is
the safe parallelism story here, not in-process workers).

## Coverage recommendations (what "covered" means when done)

| Capability | Where proven | Minimum bar |
|---|---|---|
| Browser launch / projects / devices | config §2, smoke run all 5 projects | every project launches; mobile projects use device descriptors |
| Page navigation | `navigation.spec.js` | goto, click-nav, redirect gating, reload, back/forward on list→show→back |
| Element selectors | `selectors.spec.js` + policy above | getByRole/Label used everywhere; CSS only scoped; zero XPath |
| Assertions | `assertions.spec.js` + all specs | web-first only; no `waitForTimeout`; ≥1 soft + 1 `expect.poll` case |
| Network interception | `network.spec.js` | fulfill 500, abort external, observe POST response + CSRF token in request |
| Screenshots | `artifacts.spec.js` + §8 | manual fullPage shot + 3–4 committed `toHaveScreenshot` baselines |
| Video | config `retain-on-failure` | verified `video.webm` produced on a forced failure (local check, not a committed failing test) |
| Headless/headed/debug | §7 README commands | headed + `--ui` + trace replay each used at least once during development |
| Downloads/popups/dialogs | `artifacts.spec.js`, pdf-share, delete flows | PDF `download` event; share-link popup; native confirm accepted |
| Uploads | coaching import (if file input exists) | `setInputFiles` round-trip; else mark n/a with reason |
| Locale/clock | navigation spec (mr switch), `timezoneId` in config | language switch changes heading text and back; no date-dependent flake (seed relative dates) |
| Auth gating/permissions | auth + per-module §6.6–6.7 | guest→login, restricted→403/no-button, cross-tenant→404 for every module |
| Parallelism/retries/sharding | config + §9 | v1 `workers:1`; sharding documented & CI-ready |

Explicitly **not** covered by Playwright (keep in PHPUnit): ledger arithmetic,
invoice numbering sequences, service-layer rules, PDF rendering internals, WhatsApp API.

## Validation gates (implementer runs, in order, before calling it done)

1. `npm run test:e2e -- --project=chromium tests/e2e/auth.spec.js tests/e2e/navigation.spec.js` — pass.
2. Full capability set (§4) green on Chromium; then Firefox, WebKit, both mobile projects.
3. Core specs (§5) green on all 5 projects; `npx playwright show-report` reviewed.
4. Module specs (§6) added module-by-module, each green on Chromium before moving on;
   all 15 files exist with §6.1–6.7 addressed or marked n/a.
5. Full run: `npm run test:e2e` — exit 0; artifacts present
   (`playwright-report/index.html`, a `trace.zip`, screenshot on failure path verified).
6. Regression guard: `php artisan test` still green (Playwright must not have needed
   any production-code change except, at most, `data-testid` additions per §4 policy);
   `git status` shows no committed `e2e.sqlite`/`.auth`/reports.
7. Re-run gate 5 a second consecutive time (fresh DB via global-setup) — green both times
   proves no dev-DB or ordering leakage.

## Out of scope

- Creating the GitHub Actions workflow (deferred, §9 snippet provided).
- TypeScript migration (decision #3).
- Page Object framework, `playwright-report` publishing to external services,
  BrowserStack/device-cloud execution.
- Load/performance testing, axe accessibility audits (possible later add-on:
  `@axe-core/playwright` against guest pages — not v1).
- Any change to application behaviour; test-only seeders and (rare) `data-testid`
  attributes are the only permitted non-test changes.

## GST correctness & coverage (per user requirement)

### Single source of truth (already correct)
`App\Support\InvoiceCalculator::calculate()` (`app/Support/InvoiceCalculator.php`) is the
single GST math implementation. It supports:
- **Exclusive** (default): `amount = qty × rate`, `tax = round(amount × gst/100)`, `total = amount + tax`.
- **Inclusive** (`tax_inclusive=true`): `gross = qty × rate` (MRP), `tax = round(gross × gst/(100+gst))`, `amount = gross − tax`.
- Allowed slabs: `['0','0.25','3','5','12','18','28']`, validated via `Rule::in(ALLOWED_GST)`.
- CGST/SGST split: `InvoiceController.php:151-152` → `cgst = intdiv(tax_paise, 2)`, `sgst = tax − cgst` (intra-state Maharashtra).

Modules routing through `InvoiceCalculator` with a stored `gst_rate` already calculate
correctly: core invoices, retail bills (inclusive toggle), pharmacy (inclusive), coaching,
gym memberships, agri credit sales.

JS recalc in `invoices/create.blade.php`, `invoices/edit.blade.php`, `retail/bill/create.blade.php`
mirrors the PHP math per line.

### Gap modules — GST hardcoded to '0' (no selection, no validation, no frontend selector)
These modules always bill at 0% GST and do NOT offer a GST percentage choice:
| Module | Service/file | Lines |
|---|---|---|
| Tailor | `app/Tailor/Services/OrderService.php` | 202, 210 |
| Broker | `app/Broker/Services/RentalService.php` | 31 |
| Broker | `app/Broker/Services/DealService.php` | 50 |
| Builder | `app/Builder/Services/RunningBillService.php` | 75 |
| Builder | `app/Builder/Services/MilestoneService.php` | 36 |
| Clinic | `app/Clinic/Services/ConsultationService.php` | 60 |
| Transport | `app/Transport/Services/LrService.php` | 157 |
| Transport | `app/Transport/Services/BillingService.php` | 65 |
| Gym | `app/Gym/Services/GymFeatureService.php` | 34 (PT packs / class add-on) |

### Tasks to make GST correct & selectable everywhere

**GST-1. Gap-module GST selection (production change — implementation agent only)**
For each gap module above:
1. Add `gst_rate` to the model `$fillable` and a migration column if absent.
2. Add controller validation `'gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)]` (or nullable where the entity already exists).
3. Route line creation through `InvoiceCalculator::calculate($lines)` using the stored `gst_rate`, persisting `amount_paise`/`tax_paise`.
4. Add a frontend `<select id="gst_rate" name="...">` populated from `InvoiceCalculator::ALLOWED_GST` in the module's create/edit form.
5. Wire inclusive/exclusive toggle where the module bills MRP-inclusive goods (pharmacy/retail pattern).

**GST-2. E2E GST slab assertions (tests/e2e/core/invoices.spec.js)**
Add cases asserting hand-computed totals through the real UI:
- Exclusive 18%: qty 1 × ₹1000 → tax ₹180.00, total ₹1180.00.
- Exclusive 0%: qty 2 × ₹250 → tax ₹0.00, total ₹500.00.
- Exclusive 12%: qty 1 × ₹850 → tax ₹102.00, total ₹952.00.
- Exclusive 28%: qty 1 × ₹500 → tax ₹140.00, total ₹640.00.
- Inclusive 18%: tick `tax_inclusive`, qty 1 × MRP ₹118 → amount ₹100.00, tax ₹18.00, total ₹118.00.
- Inclusive 5%: tick `tax_inclusive`, qty 1 × MRP ₹105 → amount ₹100.00, tax ₹5.00, total ₹105.00.
Assert `t-sub`, `t-tax`, `t-total` JS totals AND the persisted invoice show page amounts.

**GST-3. E2E GST for other modules with selectors**
Retail bill (inclusive toggle), pharmacy product/sale, gym plan, agri product, coaching batch,
society charge head, salon service/product, photographer package/booking, events booking —
assert the selected slab flows through to the saved total_paise/tax_paise on the show page.

**GST-4. Rounding boundary note (documented, not a bug)**
Per-line `round()` means `sum(line tax)` may differ by 1 paise from `round(total × gst/100)`
across multi-line invoices. This is standard per-line rounding; PHPUnit `SupportTest`
already locks the expected values. Do not change without updating `tests/Unit/SupportTest.php`.

## Out of scope
