# Playwright E2E tests

Real-browser tests for maha-core: capability proofs (`auth`, `navigation`,
`selectors`, `assertions`, `network`, `artifacts` specs at the root of this
folder), core flows (`core/`), super-admin (`admin/`), and one spec per
tenant module with CRUD + validation + wrong-tenant denial (`modules/`).
Business-rule arithmetic stays in PHPUnit (`tests/Feature`); this suite
proves browser behaviour: rendering, forms, navigation, downloads,
dialogs, locale, network.

## Setup (one time)

```powershell
npm install
npx playwright install chromium firefox webkit   # all engines for the 5 projects
```

No `npm run build` is needed: the Blade views use static assets, not `@vite`.

## Run

```powershell
npm run test:e2e                                  # headless, all 5 projects (chromium, firefox, webkit, mobile-chrome, mobile-safari)
npx playwright test tests/e2e/auth.spec.js --project=chromium
npx playwright test tests/e2e/modules/pharmacy.spec.js --project=firefox
npm run test:e2e:headed                           # headed Chromium
npx playwright test --ui                          # UI mode: timeline, watch mode, locator picker
npx playwright test --debug                       # headed + inspector (step, pause on error)
$env:PWDEBUG='console'; npm run test:e2e          # playwright.pause() debug API in specs
```

Environment knobs: `PW_PORT` (default `8000`), `PW_BASE_URL` (external
server instead of the managed `webServer`), `CI` (retries=2, HTML reporter
with `open: 'never'`).

`npm run test:e2e` runs the five projects one at a time through
`tests/e2e/run-all.mjs` (chromium, firefox, webkit, mobile-chrome,
mobile-safari). Each project invocation re-runs global-setup, so every
project starts from its own fresh, seeded database.

## What happens before any test runs

`playwright.config.js` starts `php artisan serve` on `PW_PORT` with
`APP_ENV=testing`, `APP_LOCALE=en`, and `DB_DATABASE=database/e2e.sqlite` —
**never the dev database** (`reuseExistingServer: false` on purpose: a
Laragon server already on the port would silently serve the dev DB).
`global-setup.js` then runs `migrate:fresh` + `E2ESeeder` (RoleSeeder's
tenant and role-user fixtures + retail & agri fixtures + a throwaway logout user)
and mints one `storageState` per role into `.auth/<role>.json`.
Credentials live in `fixtures.js` (`ROLES`).
Each project invocation (`run-all.mjs` loops over the projects) re-runs
this setup, so no project sees another project's data.

Two deliberate deviations from a naive setup, both forced by the app:

- **No UI login per role in global-setup.** `POST /login` is
  `throttle:6,1` and every login shares `127.0.0.1`, so 20 UI logins
  would 429. `make-session.php` instead creates a genuine file-backed
  Laravel session (encrypted cookie value included, exactly as
  `EncryptCookies` expects) and Playwright saves it as `storageState`.
  The real UI login/logout/register flows are covered in `auth.spec.js`
  (Chromium-only there, to stay under the throttle).
- **`SESSION_DRIVER=file` / `CACHE_STORE=file`** in the webServer env
  (not `array` like PHPUnit): `artisan serve` workers are separate
  processes; per-process array stores would flake sessions.

## Rules for writing specs here

- Selector priority: `getByRole(name)` > `getByLabel` > placeholder/text >
  scoped `locator()` CSS > `data-testid` (last resort; unused so far).
  No XPath. Scope repeated controls inside their row (`rowByText` +
  `editRow`/`deleteRow` helpers in `fixtures.js`).
- Web-first assertions only (`expect(locator).toBeVisible()` etc.).
  **Never `waitForTimeout`.**
- Every mutation test creates uniquely-named entities (see `suffix()` /
  `uniquePhone()` in `fixtures.js`). Tests must not assume an empty DB
  or execution order within a project: `workers: 1`,
  `fullyParallel: false`. Each project runs with its own fresh database
  (see `run-all.mjs`).
- Native `confirm()` dialogs: call `acceptDialogs(page)` before clicking
  destructive buttons.
- The logout spec uses a dedicated throwaway user: logout destroys the
  minted session server-side, so sharing the retail owner's state would
  poison every later spec in the run.

## Artifacts & debugging

On failure, Playwright keeps `test-results/<test>/` with a screenshot,
`video.webm` (`video: 'retain-on-failure'`), and a trace
(`trace: 'on-first-retry'`). Inspect with:

```powershell
npx playwright show-report
npx playwright show-trace test-results/<test>/trace.zip
npx playwright codegen http://127.0.0.1:8000/login   # recorder; hand-fix selectors to the policy above
```

Visual baselines (`toHaveScreenshot` in `artifacts.spec.js`) are
per-project and **OS-specific**: regenerate on the machine that owns
them with `npx playwright test artifacts --update-snapshots` and commit
the PNGs under `artifacts.spec.js-snapshots/`.

## CI (ready, not enabled)

The config is CI-ready (env-driven port/retries/reporter, fresh DB per
run). When the suite is green locally, add `.github/workflows/playwright.yml`
per the plan snippet in `.kilo/plans/1797267525450-playwright-e2e-test-plan.md`
§9 (shard ×4, upload `playwright-report/` + `test-results/`), and
regenerate screenshot baselines on Linux at that point. Sharding is the
safe parallelism story (fresh VM + fresh `e2e.sqlite` per shard), not
in-process workers.
