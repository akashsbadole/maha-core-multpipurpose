<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs out sessions whose stored password hash no longer matches the current
 * account password. The stored hash is keyed by user id so a browser switching
 * accounts in the same session does not inherit another account's hash.
 */
class EnsureSessionPasswordMatches
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! $request->user() || ! $request->user()->getAuthPassword()) {
            return $next($request);
        }

        $guard = Auth::guard();
        $user = $request->user();
        $key = $this->sessionKey($guard instanceof StatefulGuard ? $guard->getName() : 'web', $user->getAuthIdentifier());
        $current = $this->fingerprint($guard, (string) $user->getAuthPassword());
        $stored = $request->session()->get($key);

        if ($stored === null) {
            $request->session()->put($key, $current);
        } elseif (! is_string($stored) || ! hash_equals($current, $stored)) {
            if ($guard instanceof StatefulGuard) {
                $guard->logoutCurrentDevice();
            } else {
                $guard->logout();
            }
            $request->session()->invalidate();

            throw new AuthenticationException('Unauthenticated.', [$guard instanceof StatefulGuard ? $guard->getName() : 'web']);
        }

        $response = $next($request);

        if (($active = $request->user()) !== null && $active->getAuthPassword()) {
            $request->session()->put(
                $this->sessionKey($guard instanceof StatefulGuard ? $guard->getName() : 'web', $active->getAuthIdentifier()),
                $this->fingerprint($guard, (string) $active->getAuthPassword())
            );
        }

        return $response;
    }

    private function sessionKey(string $guardName, mixed $userId): string
    {
        return 'auth_password_hash_' . $guardName . '_' . $userId;
    }

    private function fingerprint(object $guard, string $passwordHash): string
    {
        if (method_exists($guard, 'hashPasswordForCookie')) {
            return (string) $guard->hashPasswordForCookie($passwordHash);
        }

        return hash('sha256', $passwordHash);
    }
}
