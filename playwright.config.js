// @ts-check
import { defineConfig, devices } from '@playwright/test';

const PORT = process.env.PW_PORT ?? 8000;
const baseURL = process.env.PW_BASE_URL ?? `http://127.0.0.1:${PORT}`;

export default defineConfig({
  testDir: './tests/e2e',
  globalSetup: './tests/e2e/global-setup.js',
  timeout: 30_000,
  expect: { timeout: 5_000 },
  // Shared e2e.sqlite file: serial execution in v1 (see tests/e2e/README.md).
  fullyParallel: false,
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
    { name: 'chromium', use: { browserName: 'chromium' } },
    { name: 'firefox', use: { browserName: 'firefox' } },
    { name: 'webkit', use: { browserName: 'webkit' } },
    { name: 'mobile-chrome', use: { ...devices['Pixel 7'] } },
    { name: 'mobile-safari', use: { ...devices['iPhone 14'] } },
  ],
  webServer: {
    command: `php artisan serve --host=127.0.0.1 --port=${PORT}`,
    url: baseURL,
    // Never silently reuse a Laragon/dev server on this port: it would be
    // backed by the dev database, not e2e.sqlite. Fail loudly instead.
    reuseExistingServer: false,
    timeout: 60_000,
    env: {
      APP_ENV: 'testing',
      // Pin English so accessible names match lang/en (app default is mr).
      APP_LOCALE: 'en',
      APP_DEBUG: 'true',
      BCRYPT_ROUNDS: '4', // test-only: hashing 51 seeded users at rounds=12 costs ~13s
      DB_CONNECTION: 'sqlite',
      DB_DATABASE: 'database/e2e.sqlite',
      // file (not array): `php artisan serve` may use multiple worker
      // processes; array sessions/cache are per-process and would flake.
      SESSION_DRIVER: 'file',
      CACHE_STORE: 'file',
      QUEUE_CONNECTION: 'sync',
      MAIL_MAILER: 'array',
      PHP_CLI_SERVER_WORKERS: '4',
    },
  },
});
