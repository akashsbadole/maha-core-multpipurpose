# Deployment — maha-core

Verified state: Laravel **12.77.0**, PHP **8.3.26**, Composer **2.9.2**, `mpdf/mpdf` **8.3.2**, Playwright **1.66.0**. Local `.env` is configured for `APP_ENV=production` on MySQL (`DB_CONNECTION=mysql`, database `mahacore`); `.env.example` defaults to SQLite for zero-config installs. Migrations: **48 files**. PHPUnit: **454 passed (14,031 assertions)** on SQLite `:memory:` (`php artisan test --compact`). Dependency audits: `composer audit` — no advisories; `npm audit --omit=dev` — 0 vulnerabilities. Browser E2E: `tests/e2e/` (Playwright: chromium, firefox, webkit, mobile-chrome, mobile-safari). Windows/PowerShell is primary; Linux equivalents noted where useful.

## 1. What is configured

| Item | Value | File |
|---|---|---|
| Framework / PHP / Composer | Laravel 12.77.0 / PHP 8.3.26 / Composer 2.9.2 | `composer.json`, `composer.lock` |
| PDF library | `mpdf/mpdf` 8.3.2 | `composer.json` |
| Skeleton merge | Fresh Laravel 12 skeleton merged into the overlay so the app runs standalone (artisan, `public/index.php`, `.htaccess`, providers, defaults) | repo-wide |
| `DatabaseSeeder` | Neutralized (no-op) — does not seed demo/production data by default | `database/seeders/DatabaseSeeder.php` |
| ExampleTests | Removed; only real app tests remain | `tests/…ExampleTest.php` |
| PHPUnit DB | Forced SQLite `:memory:`, array cache/session, array mail for every test run | `phpunit.xml` |
| Environment | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generated (never commit/print it) | `.env` |
| URL (placeholder) | `APP_URL=http://localhost:8000` — **change before real use** (§4, §8) | `.env`, `.env.example:6` |
| App name (placeholder) | `APP_NAME="MahaCore"` / `"Your Product Name"` — set your brand | `.env`, `.env.example:1` |
| Timezone / locale | `Asia/Kolkata` (`APP_TIMEZONE`), locale `mr` (`APP_LOCALE`), both env-driven | `.env.example:8,11`, `config/app.php` |
| Cache / session / queue | `CACHE_STORE=file`, `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync` | `.env.example` |
| Logging / mail | `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, `MAIL_MAILER=log` (no real mail sent until SMTP/API mail is configured) | `.env.example` |
| Password reset | Self-service e-mail reset via Laravel's password broker (hashed, single-use, 60-minute tokens, throttled); inactive accounts never receive mail or reset | `app/Http/Controllers/PasswordResetController.php`, `config/auth.php` |
| Audit log | Model create/update/delete plus login/logout/password events; secrets redacted; `AUDIT_LOG_ENABLED=true`; `/audit` (tenant) and `/admin/audit` (platform) | `app/Services/AuditLogger.php`, `config/audit.php` |
| Database | `.env.example`: SQLite; local `.env`: MySQL `mahacore` | `.env.example:25-31`, `config/database.php` |
| SQLite pragmas | `DB_FOREIGN_KEYS=true`, `DB_BUSY_TIMEOUT=5000`, `DB_JOURNAL_MODE=wal`, `DB_SYNCHRONOUS=NORMAL` | `.env.example:27-30`, `config/database.php` |
| Security headers | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` applied to every web response | `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php` |

## 2. Prerequisites

- PHP **8.2+** (8.3.26 verified) with `mbstring`, `gd` (required by mpdf), `openssl`, `curl`, `dom`, `xml`, `ctype`, `fileinfo`, `filter`, `json`, `tokenizer`; plus `pdo_mysql` + `mysql` for MySQL **or** `pdo_sqlite` + `sqlite3` for SQLite.
- Composer **2** (2.9.2 verified). Web server (Apache/nginx/PHP-FPM) with docroot = **`public/`** only — never the project root.
- Writable: `storage/`, `bootstrap/cache/`, and `public/storage` link or public disk for uploaded logos (`php artisan storage:link`). Run as the web-server user on Linux.
- Optional: `sqlite3` CLI for SQLite backups (§9). Node 20+ only needed to run Playwright E2E tests, not for serving the app.

## 3. First deploy / redeploy (PowerShell)

```powershell
cd C:\laragon\www\maha-core

# Dependencies. True production: --no-dev --optimize-autoloader.
# NOTE: tests need dev dependencies (phpunit), so use plain
# `composer install` on any machine where you run the test suite.
composer install --no-dev --optimize-autoloader

# Env: copy ONLY if .env is missing — never overwrite an existing .env
# (it holds APP_KEY and real settings).
if (-not (Test-Path .env)) { Copy-Item .env.example .env }

# 1) Set a real APP_URL=https://your-domain BEFORE sending any customer
#    links (customer PDF links are built from APP_URL).
# 2) Set a real APP_NAME.
# 3) / 4) Set DB_CONNECTION and credentials (MySQL recommended for multi-user
#    production; SQLite is fine for a single-shop install).
# 5) Ensure APP_ENV=production and APP_DEBUG=false.
# 6) On HTTPS, also set SESSION_SECURE_COOKIE=true.
# 7) Configure MAIL_* (SMTP/API) so password reset e-mails are delivered;
#    MAIL_MAILER=log only writes reset links to storage/logs.
notepad .env

# App key: ONLY on a brand-new install with no data yet.
# php artisan key:generate
# >>> NEVER regenerate APP_KEY after data exists: it breaks encrypted
# >>> tenant WhatsApp tokens and existing sessions (encrypted payloads
# >>> become undecryptable). Losing .env = losing those secrets.

# SQLite only: create the file if missing (SQLite fails without it).
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File database\database.sqlite
}

# MySQL only: create the empty database first, e.g.
# CREATE DATABASE mahacore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

php artisan migrate --force
php artisan storage:link
php artisan optimize
```

First user: open the site and use the register flow on `/login` to create the first business account (30-day trial, owner role). **Do not run `demo:seed` in production** — it is guarded to local/testing and creates demo data. `DemoSeeder` is a legacy local-only wrapper.

Linux equivalents: `cp -n .env.example .env`, `touch database/database.sqlite` (SQLite only), `chmod -R ug+w storage bootstrap/cache`, `php artisan storage:link`, then the same `migrate`/`optimize`.

## 4. How to run (pick one)

### A. Laragon Apache — this machine (recommended)

Point a vhost's `DocumentRoot` at `C:\laragon\www\maha-core\public`:

```apache
<VirtualHost *:80>
    ServerName maha-core.test
    DocumentRoot "C:/laragon/www/maha-core/public"
    <Directory "C:/laragon/www/maha-core/public">
        AllowOverride All
        Require all granted
    </Directory>
    DirectoryIndex index.php
</VirtualHost>
```

Enable pretty URLs / HTTPS in Laragon, then serve `https://maha-core.test/up`
(health check). Routing is handled by the skeleton `public/.htaccess`
(`AllowOverride All` is required for it).

### B. Quick LAN test — `php artisan serve` (dev-grade only)

```powershell
php artisan serve --host=127.0.0.1 --port=8000   # this machine only
php artisan serve --host=0.0.0.0    --port=8000   # LAN-visible
```

Explicitly dev-grade: single-process dev server, no HTTPS hardening.
Never use as public production.

### C. Linux nginx + PHP-FPM (sketch)

```nginx
server {
    listen 443 ssl;
    server_name your-domain;
    root /var/www/maha-core/public;
    index index.php;
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;  # adjust to your FPM
    }
}
```

Redirect port 80 to 443 at the web server and keep the app behind HTTPS so
cookies (with `SESSION_SECURE_COOKIE=true`) are never sent in cleartext.

## 5. Scheduler & queue

Scheduled jobs (`routes/console.php`): daily payment reminders (`reminders:send-due`,
10:00 Asia/Kolkata) and error-log pruning (`errors:prune`, 03:00). They only run
if `schedule:run` fires every minute.

Linux cron:

```cron
* * * * * cd /path/to/maha-core && php artisan schedule:run >> /dev/null 2>&1
```

Windows Task Scheduler: create a task, trigger **every minute**, action:
`php.exe artisan schedule:run` with "Start in" = project directory,
e.g. `C:\laragon\www\maha-core`.

Queue: `QUEUE_CONNECTION=sync`, so **no worker needed** — jobs run inline.

## 6. Verify

```powershell
php artisan about --only=environment   # confirm env, keys, DB, cache compile
curl.exe -i http://localhost:8000/up   # expect HTTP 200
```

Tests — **critical ordering** when `.env` has a cached production config:

```powershell
php artisan config:clear   # REQUIRED first: cached prod config masks phpunit's sqlite :memory:
php artisan test --compact # expect: 454 passed (14,031 assertions)
php artisan optimize       # REQUIRED after: restore cached prod config
```

If `.env` itself points at MySQL/SQLite and not a stale cached config, plain
`php artisan test` still runs against SQLite `:memory:` because `phpunit.xml`
overrides `DB_CONNECTION`/`DB_DATABASE`. Clearing config first is always safe.

Optional browser E2E (uses its own `database/e2e.sqlite` and starts
`php artisan serve` on port 8000; never touches the production database):

```powershell
npm run test:e2e
```

`npm run test:e2e` (via `tests/e2e/run-all.mjs`) runs the five projects
one at a time; each project invocation re-seeds `database/e2e.sqlite`,
so every project starts from a fresh database.

## 7. Production security checklist

- `APP_ENV=production`, `APP_DEBUG=false`, real `APP_KEY` (never rotate after data exists), `LOG_LEVEL=warning`.
- HTTPS only + `SESSION_SECURE_COOKIE=true`; change placeholder `APP_URL`/`APP_NAME`.
- Do not commit `.env`, `CREDENTIALS.md`, or `storage/` contents; back up `.env` securely (it is the only copy of `APP_KEY` and encrypted WhatsApp tokens).
- Keep dependencies current: run `composer audit` and `npm audit --omit=dev` before deploy.
- Default headers are applied to every web response by `SecurityHeaders`; if you terminate TLS at a proxy, also add HSTS at the proxy level once HTTPS is confirmed working.
- Authorization is enforced server-side: `auth` + tenant scoping (`BelongsToTenant`, `TenantContext`) + role/permission middleware + per-module `Ensure*` business-type gates. Uploads are limited to raster images (`jpeg/png/jpg/webp`); SVG uploads are rejected.
- Public PDF links are HMAC-signed and expiring; passbook/statement/invoice PDFs resolve the tenant from the signed record. Keep `APP_KEY` secret or those links and encrypted tokens can be forged/decrypted.
- Staff accounts cannot edit settings, manage staff, view tenant-wide reports, or access the platform admin area; only platform `super_admin` users (no tenant) can access `/admin`.
- Login/register/password endpoints are rate-limited; inactive users/tenants and expired trials are blocked by tenant middleware.
- Self-service password reset requires real `MAIL_*` credentials and an HTTPS `APP_URL`; reset tokens are stored hashed, expire after 60 minutes, are single-use and throttled, and inactive accounts can neither request nor complete a reset.
- Password change/reset rotates `remember_token`, clears database session rows, and invalidates other browser sessions via the password-hash fingerprint middleware (`EnsureSessionPasswordMatches`); the current browser stays signed in.
- Audit logging (`AUDIT_LOG_ENABLED=true`) records model CRUD plus login/logout/password events with secrets replaced by `[Redacted]` (never plaintext or hashes). Tenant audit at `/audit` requires `settings.manage`; platform audit at `/admin/audit` requires `super_admin`. Audit rows include actor/IP/user-agent metadata, so protect database backups accordingly.
- Error tracker (`ERROR_TRACKER_ENABLED`) scrubs sensitive keys and only records non-HTTP exceptions when enabled in production.

## 8. Database notes (SQLite vs MySQL)

- **MySQL/MariaDB (recommended for production)**: set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; the local `.env` is already on MySQL (`mahacore`). `utf8mb4` is required for Marathi/Hindi text. Row-level locking (`lockForUpdate`) works normally, which protects invoice numbering, stock decrement and token races.
- **SQLite** (`.env.example` default): fine for a single-shop, few-staff install. Single-writer: WAL mode, `busy_timeout=5000` and `synchronous=NORMAL` mitigate contention. `lockForUpdate()` is a no-op on SQLite, so invoice-number/stock races can collide under heavy simultaneous staff use (unique constraints still reject duplicates). `database is locked` errors remain possible under contention.
- Before taking real traffic, replace placeholder `APP_URL=http://localhost:8000` with your real HTTPS domain (customer PDF links use `APP_URL`) and set `SESSION_SECURE_COOKIE=true` on HTTPS.

## 9. Backup

### MySQL

```powershell
mysqldump --single-transaction --routines --triggers -u <user> -p mahacore > backup\mahacore.sql
```

Restore into an empty database, then `php artisan migrate --force` + `php artisan optimize`.

### SQLite

Stop writes (or use the online-safe `VACUUM INTO`), then copy the file:

```powershell
# Offline (app stopped / maintenance): copy these if present
Copy-Item database\database.sqlite backup\database.sqlite
Copy-Item database\database.sqlite-wal backup\database.sqlite-wal -ErrorAction SilentlyContinue
Copy-Item database\database.sqlite-shm backup\database.sqlite-shm -ErrorAction SilentlyContinue

# Online-safe alternative (sqlite3 CLI):
sqlite3 database\database.sqlite "VACUUM INTO 'backup/database-backup.sqlite'"
```

Restore: replace `database\database.sqlite` with the backup (remove stale
`-wal`/`-shm` first), then `php artisan migrate --force` + `php artisan optimize`.

Also back up `storage/app/private` (PODs, bills, site photos) and `storage/app/public`
(tenant logos), or move them to object storage before scaling horizontally.

## 10. Updates / rollback

```powershell
composer install --no-dev --optimize-autoloader   # or plain, see §3 note
php artisan migrate --force
php artisan optimize          # rebuilds cached config/routes/views
```

Any `.env`/config change needs `php artisan optimize:clear` then
`php artisan optimize` (plain `optimize` also rebuilds, but clear first
if things look stale — §12). Rollback one step:
`php artisan migrate:rollback --force`; roll back all:
`php artisan migrate:reset --force` (destructive — backup first, §9).

## 11. Known MVP limitations

- Password reset e-mails require real mail configuration: `.env.example` ships `MAIL_MAILER=log`, which only writes the reset link to `storage/logs`. Configure an SMTP/API mailer and set `APP_URL` to your HTTPS domain before public launch.
- Audit logging covers Eloquent model events and login/logout/password activity, not raw query-builder bulk updates (`DB::table(...)->update()`), read access, or database-level changes.
- `audit_logs` has no automatic pruning/retention yet; archive or prune old rows according to your retention policy.
- WhatsApp sending depends on configured templates/credentials; without them reminders fall back to logged/queued behavior.
- Demo seed credentials documented in the README are for local/testing only and must never be enabled in production.

## 12. Troubleshooting

| Symptom | Fix |
|---|---|
| `database is locked` | Expected occasionally under SQLite contention (§8). Ensure WAL is on, retry; reduce concurrent writers or move to MySQL. |
| Config/env change has no effect | `php artisan optimize:clear` then `php artisan optimize` (stale `bootstrap/cache/*.php`). |
| Tests hitting real DB / failing oddly | `php artisan config:clear` before `php artisan test`, `optimize` after (§6). |
| `storage`/`bootstrap/cache` not writable | Grant the web/PHP user write access (Linux: `chown`/`chmod -R ug+w storage bootstrap/cache`). |
| Uploaded logos/files 404 | Run `php artisan storage:link` and confirm `public/storage` exists. |
| Password reset e-mails not arriving | `.env.example` defaults `MAIL_MAILER=log`; configure SMTP/API `MAIL_*`, check `APP_URL` matches your real HTTPS domain, then `php artisan optimize:clear && php artisan optimize`. |
| Something looks broken, need logs | `storage/logs/` (daily channel, rotated); check today's `laravel-YYYY-MM-DD.log`. |
| `No application encryption key` (`APP_KEY` missing) | `php artisan key:generate` — **only before first use / with no encrypted data yet** (§3 warning). |
| 404 on every route (Apache) | Docroot must be `public/` and `AllowOverride All` set so `public/.htaccess` applies (§4A). |
