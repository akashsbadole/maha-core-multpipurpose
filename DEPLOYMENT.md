# Deployment — maha-core

Verified state: Laravel **12.77.0**, PHP **8.3.26**, Composer **2.9.2**, `mpdf/mpdf` **8.3**. The overlay/scaffold was not runnable standalone and was made runnable in place (§1). Migrated: **13 migrations, 32 tables**, `database/database.sqlite` ~316 KB. Tests: **62 passed (284 assertions)** on SQLite `:memory:`. `php artisan optimize` run (`bootstrap/cache/*.php` present). Smoke: `/up` 200, `/` 302 → `/dashboard`, `/login` 200. Windows/PowerShell is primary; Linux equivalents noted where useful.

## 1. What was configured

| Item | Value | File |
|---|---|---|
| Framework / PHP / Composer | Laravel 12.77.0 / PHP 8.3.26 / Composer 2.9.2 | `composer.json`, `composer.lock` |
| PDF library | `mpdf/mpdf` 8.3 | `composer.json` |
| Skeleton merge | Fresh Laravel 12 skeleton merged into the overlay so the app runs standalone (artisan, `public/index.php`, `.htaccess`, providers, defaults) | repo-wide |
| `DatabaseSeeder` | Neutralized (no-op) — does not seed demo/production data by default | `database/seeders/DatabaseSeeder.php` |
| ExampleTests | Removed; only real app tests remain | `tests/…ExampleTest.php` |
| PHPUnit DB | Forced SQLite `:memory:` for every test run | `phpunit.xml:25-26` |
| Environment | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generated (never commit/print it) | `.env` |
| URL (placeholder) | `APP_URL=http://localhost:8000` — **change before real use** (§3, §9) | `.env`, `.env.example:6` |
| App name (placeholder) | `APP_NAME="Your Product Name"` — change to your brand | `.env`, `.env.example:1` |
| Timezone / locale | `Asia/Kolkata` (`APP_TIMEZONE`), locale `mr` (`APP_LOCALE`), both env-driven | `.env.example:8,11`, `config/app.php:68,81` |
| Cache / session / queue | `CACHE_STORE=file`, `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync` | `.env.example:33,41,43` |
| Logging / mail | `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, `MAIL_MAILER=log` (no real mail sent) | `.env.example:20,23,53` |
| Database driver | `DB_CONNECTION=sqlite` | `.env.example:25`, `config/database.php:19` |
| Database path | `.env`: `C:\laragon\www\maha-core\database\database.sqlite`; `.env.example`: relative `database/database.sqlite` | `.env`, `.env.example:26` |
| SQLite pragmas | `DB_FOREIGN_KEYS=true`, `DB_BUSY_TIMEOUT=5000`, `DB_JOURNAL_MODE=wal`, `DB_SYNCHRONOUS=NORMAL`, all env-driven | `.env.example:27-30`, `config/database.php:39-42` |
| Optimization | `php artisan optimize` run; `bootstrap/cache/*.php` present | `bootstrap/cache/` |

## 2. Prerequisites

- PHP **8.2+** (8.3.x verified) with `pdo_sqlite`, `sqlite3`, `mbstring`, `gd` (required by mpdf), plus Laravel defaults (`ctype`, `curl`, `dom`, `filter`, `json`, `openssl`, `tokenizer`, `xml`).
- Composer **2** (2.9.2 verified). Web server (Apache/nginx/PHP-FPM) with docroot = **`public/`** only — never the project root.
- Writable: `storage/` and `bootstrap/cache/` (web-server user on Linux). Optional: `sqlite3` CLI for backups (§7).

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
# 2) Set a real APP_NAME (placeholder is "Your Product Name").
# 3) On HTTPS, also set SESSION_SECURE_COOKIE=true.
notepad .env

# App key: ONLY on a brand-new install with no data yet.
# php artisan key:generate
# >>> NEVER regenerate APP_KEY after data exists: it breaks encrypted
# >>> tenant WhatsApp tokens and existing sessions (encrypted payloads
# >>> become undecryptable). Losing .env = losing those secrets.

# Database file: create only if missing (SQLite fails without it).
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File database\database.sqlite
}

php artisan migrate --force
php artisan optimize
```

First user: open the site, use the register flow on `/login` to create the
first account. **Do not run `demo:seed` in production** — it is guarded to
local/testing and creates demo data. `DemoSeeder` is a legacy local-only
wrapper; use `demo:seed` for the full core + module fixture set.

Linux equivalents: `cp -n .env.example .env`, `touch database/database.sqlite`,
`chmod -R ug+w storage bootstrap/cache`, then the same `migrate`/`optimize`.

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

Enabled pretty URL / HTTPS in Laragon then serves
`https://maha-core.test/up` (health check). Routing is handled by the
skeleton `public/.htaccess` (`AllowOverride All` is required for it).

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

## 5. Scheduler & queue

Scheduled reminders (daily 10:00, `routes/console.php`) only run if
`schedule:run` fires every minute.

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

Tests — **critical ordering**:

```powershell
php artisan config:clear   # REQUIRED first: cached prod config masks phpunit's sqlite :memory:
php artisan test           # expect: 62 passed (284 assertions)
php artisan optimize       # REQUIRED after: restore cached prod config
```

## 7. Backup SQLite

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

## 8. Updates / rollback

```powershell
composer install --no-dev --optimize-autoloader   # or plain, see §3 note
php artisan migrate --force
php artisan optimize          # rebuilds cached config/routes/views
```

Any `.env`/config change needs `php artisan optimize:clear` then
`php artisan optimize` (plain `optimize` also rebuilds, but clear first
if things look stale — §10). Rollback one step:
`php artisan migrate:rollback --force`; roll back all:
`php artisan migrate:reset --force` (destructive — backup first, §7).

## 9. SQLite production caveats (honest)

- SQLite is **single-writer / low-concurrency**: fine for a single-shop,
  few-staff install; not for many simultaneous writers.
- Mitigations already in place: WAL journal mode, `busy_timeout=5000`,
  `synchronous=NORMAL` (§1) — writes wait/retry briefly instead of failing.
- `lockForUpdate()` is a **no-op on SQLite**: invoice-number sequence,
  stock decrement, and token races can collide under heavy simultaneous
  staff use. Unique constraints still protect invoice numbers (duplicates
  are rejected, never silently doubled).
- `database is locked` errors remain possible under contention. If
  concurrent writers grow, move to MySQL/MariaDB (connections already
  stubbed in `config/database.php:45-83`) and change `DB_CONNECTION`.
- Before taking real traffic: replace placeholder `APP_NAME` and
  `APP_URL=http://localhost:8000` with your real HTTPS domain (customer
  PDF links use `APP_URL`), and set `SESSION_SECURE_COOKIE=true` once on HTTPS.

## 10. Troubleshooting

| Symptom | Fix |
|---|---|
| `database is locked` | Expected occasionally under SQLite contention (§9). Ensure WAL is on, retry; reduce concurrent writers or move to MySQL. |
| Config/env change has no effect | `php artisan optimize:clear` then `php artisan optimize` (stale `bootstrap/cache/*.php`). |
| Tests hitting real DB / failing oddly | `php artisan config:clear` before `php artisan test`, `optimize` after (§6). |
| `storage`/`bootstrap/cache` not writable | Grant the web/PHP user write access (Linux: `chown`/`chmod -R ug+w storage bootstrap/cache`). |
| Something looks broken, need logs | `storage/logs/` (daily channel, rotated); check today's `laravel-YYYY-MM-DD.log`. |
| `No application encryption key` (`APP_KEY` missing) | `php artisan key:generate` — **only before first use / with no encrypted data yet** (§3 warning). |
| 404 on every route (Apache) | Docroot must be `public/` and `AllowOverride All` set so `public/.htaccess` applies (§4A). |
