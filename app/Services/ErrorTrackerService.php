<?php

namespace App\Services;

use App\Models\ErrorIssue;
use App\Support\ErrorFingerprint;
use App\Support\ErrorScrubber;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class ErrorTrackerService
{
    public function enabled(): bool
    {
        $setting = config('error_tracker.enabled');
        if ($setting !== null) {
            return (bool) $setting;
        }

        return app()->environment('production');
    }

    public function shouldCapture(Throwable $e): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        return ! ($e instanceof HttpException
            || $e instanceof ValidationException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException
            || $e instanceof HttpResponseException);
    }

    public function capture(Throwable $e): bool
    {
        if (! $this->shouldCapture($e)) {
            return false;
        }

        try {
            $fingerprint = ErrorFingerprint::forThrowable($e);
            $request = app()->bound('request') ? request() : null;
            $user = auth()->user();
            $tenant = app(TenantContext::class)->get();

            $context = ErrorScrubber::scrub([
                'route_name' => $request?->route()?->getName(),
                'method' => $request?->method(),
                'tenant_id' => $tenant?->getKey(),
                'business_type' => $tenant?->business_type,
                'user_id' => $user?->getKey(),
                'user_role' => $user?->role,
                'environment' => app()->environment(),
                'php_version' => PHP_VERSION,
                'laravel_version' => Application::VERSION,
            ]);
            $trace = ErrorScrubber::trace($e->getTrace());
            $now = now();

            $issue = ErrorIssue::where('fingerprint', $fingerprint)->first();
            if ($issue === null) {
                ErrorIssue::create([
                    'fingerprint' => $fingerprint,
                    'exception_class' => $e::class,
                    'message' => ErrorScrubber::cleanText($e->getMessage()),
                    'context' => $context,
                    'trace' => $trace,
                    'status' => 'unresolved',
                    'occurrences' => 1,
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                    'last_tenant_id' => $tenant?->getKey(),
                    'last_user_id' => $user?->getKey(),
                    'route_name' => $context['route_name'] ?? null,
                ]);

                return true;
            }

            $refreshSnapshot = $issue->last_seen_at === null || $issue->last_seen_at->lt($now->copy()->subSeconds(60));
            $issue->occurrences = (int) $issue->occurrences + 1;
            $issue->last_seen_at = $now;
            $issue->last_tenant_id = $tenant?->getKey() ?? $issue->last_tenant_id;
            $issue->last_user_id = $user?->getKey() ?? $issue->last_user_id;
            if ($issue->status === 'resolved') {
                $issue->status = 'unresolved';
            }
            if ($refreshSnapshot) {
                $issue->message = ErrorScrubber::cleanText($e->getMessage());
                $issue->context = $context;
                $issue->trace = $trace;
                $issue->route_name = $context['route_name'] ?? $issue->route_name;
            }
            $issue->save();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
