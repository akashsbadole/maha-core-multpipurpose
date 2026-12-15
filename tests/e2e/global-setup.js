// Global setup: fresh e2e.sqlite + seed, then one storageState per role.
//
// Runs once per Playwright invocation (browser-project independent).
// The webServer in playwright.config.js may start before or after this
// file, so we poll until the app answers before capturing states.

import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium, expect } from '@playwright/test';
import { ROLES, authDir, statePath } from './fixtures.js';

const root = path.join(path.dirname(fileURLToPath(import.meta.url)), '..', '..');

const env = {
  ...process.env,
  APP_ENV: 'testing',
  APP_LOCALE: 'en',
  APP_DEBUG: 'true',
  BCRYPT_ROUNDS: '4',
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: 'database/e2e.sqlite',
  SESSION_DRIVER: 'file',
  CACHE_STORE: 'file',
  QUEUE_CONNECTION: 'sync',
  MAIL_MAILER: 'array',
};

async function waitForServer(baseURL) {
  const deadline = Date.now() + 60_000;
  while (Date.now() < deadline) {
    try {
      const res = await fetch(baseURL, { redirect: 'manual' });
      if (res.status < 500) return;
    } catch {
      // server not up yet
    }
    await new Promise((r) => setTimeout(r, 500));
  }
  throw new Error(`Timed out waiting for app server at ${baseURL}`);
}

export default async function globalSetup(config) {
  const baseURL = config.projects[0].use.baseURL ?? 'http://127.0.0.1:8000';
  const base = new URL(baseURL);

  // 1) Fresh migrated + seeded database (never the dev database).
  execFileSync('php', ['artisan', 'migrate:fresh', '--force'], { cwd: root, env, stdio: 'inherit' });
  execFileSync(
    'php',
    ['artisan', 'db:seed', '--class=E2ESeeder', '--force'],
    { cwd: root, env, stdio: 'inherit' },
  );

  // 2) Mint a real session per role (see make-session.php), verify it in a
  //    browser, and persist it as storageState for specs to reuse.
  mkdirSync(authDir, { recursive: true });

  const browser = await chromium.launch();
  try {
    await waitForServer(baseURL);

    for (const [role, creds] of Object.entries(ROLES)) {
      const out = execFileSync('php', ['tests/e2e/make-session.php', creds.phone91], {
        cwd: root,
        env,
        encoding: 'utf8',
      });
      const { cookie, id } = JSON.parse(out.trim());

      const context = await browser.newContext({ baseURL: baseURL });
      await context.addCookies([{
        name: cookie,
        value: id,
        domain: base.hostname,
        path: '/',
        httpOnly: true,
        sameSite: 'Lax',
      }]);

      const page = await context.newPage();
      const landing = role === 'super-admin' ? '/admin' : '/dashboard';
      await page.goto(landing);
      await expect(page, `session for role ${role} should authenticate`).not.toHaveURL(/\/login$/);
      await context.storageState({ path: statePath(role) });
      await context.close();
    }
  } finally {
    await browser.close();
  }
}
