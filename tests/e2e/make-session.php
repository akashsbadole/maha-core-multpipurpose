<?php

/**
 * Test-only helper for Playwright global-setup.
 *
 * Usage: php tests/e2e/make-session.php <91-form phone>
 * Prints JSON: {"cookie": "...", "id": "..."}
 *
 * Why this exists: capturing storageState for ~20 roles via real UI logins
 * would hit the throttle:6,1 middleware on POST /login (all logins share
 * 127.0.0.1) and take minutes. This mints a genuine file-backed Laravel
 * session for the given user instead; Playwright then saves it as
 * storageState exactly like a UI login would. The real UI login flow
 * itself is covered by auth.spec.js.
 *
 * Guarded: refuses unless the database is e2e.sqlite and env is
 * testing|local, so it can never mint a session against a real database.
 */

$phone = $argv[1] ?? null;

if (! $phone) {
    fwrite(STDERR, "usage: php make-session.php <phone>\n");
    exit(1);
}

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$database = (string) config('database.connections.sqlite.database');
if (! app()->environment(['testing', 'local']) || ! str_contains($database, 'e2e.sqlite')) {
    fwrite(STDERR, "refused: requires testing|local env and e2e.sqlite database\n");
    exit(1);
}

$user = App\Models\User::where('phone', $phone)->first();
if (! $user) {
    fwrite(STDERR, "no user for phone {$phone}\n");
    exit(1);
}

auth()->login($user);
session()->save();

// Laravel's EncryptCookies middleware encrypts cookie values (with a
// CookieValuePrefix), so the browser must present the encrypted form of
// the session id — a raw id is rejected and a fresh guest session starts.
$cookieName = config('session.cookie', 'laravel_session');
$encrypter = app('encrypter');
$cookieValue = $encrypter->encrypt(
    Illuminate\Cookie\CookieValuePrefix::create($cookieName, $encrypter->getKey()) . session()->getId(),
    false
);

echo json_encode([
    'cookie' => $cookieName,
    'id' => $cookieValue,
]);
