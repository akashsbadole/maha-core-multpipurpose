<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

/**
 * Writes change history to audit_logs. Never stores secret values: matching
 * attributes are replaced with "[Redacted]" while still recording that the
 * field changed. Failures are logged and swallowed so auditing can never
 * break a customer write operation.
 */
class AuditLogger
{
    private const SENSITIVE_KEY_PATTERN = '/password|passcode|(^|_)pin($|_)|otp\b|token|secret|api[_-]?key|authorization|cookie/i';

    private const IGNORED_ATTRIBUTES = ['created_at', 'updated_at', 'remember_token', 'last_login_at'];

    public const REDACTED = '[Redacted]';

    public function recordModelEvent(string $event, Model $model): void
    {
        try {
            $old = [];
            $new = [];

            if ($event === AuditLog::EVENT_CREATED) {
                $new = $this->extractValues($model, array_keys($model->getAttributes()), false);
            } elseif ($event === AuditLog::EVENT_UPDATED) {
                $keys = array_values(array_filter(
                    array_keys($model->getChanges()),
                    fn (string $key) => ! $this->isIgnored($key)
                ));

                // Password changes are recorded through explicit events
                // (password_changed / password_reset / admin_password_reset).
                if ($keys === ['password']) {
                    return;
                }

                $old = $this->extractValues($model, $keys, true);
                $new = $this->extractValues($model, $keys, false);

                if ($old === [] && $new === []) {
                    return;
                }
            } elseif ($event === AuditLog::EVENT_DELETED) {
                $old = $this->extractValues($model, array_keys($model->getAttributes()), false);
            }

            $this->write($event, $model, $old, $new);
        } catch (Throwable $e) {
            $this->logFailure($event, $e);
        }
    }

    /**
     * Record a non-model event (login, logout, password changes, etc.).
     *
     * @param  array<string, mixed>  $options  old, new, actor, tenant_id, label
     */
    public function record(string $event, ?Model $subject = null, array $options = []): void
    {
        try {
            $old = $this->redactArray($options['old'] ?? []);
            $new = $this->redactArray($options['new'] ?? []);

            $this->write($event, $subject, $old, $new, $options);
        } catch (Throwable $e) {
            $this->logFailure($event, $e);
        }
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @param  array<string, mixed>  $options
     */
    private function write(string $event, ?Model $subject, array $old, array $new, array $options = []): void
    {
        if (! config('audit.enabled', true)) {
            return;
        }

        try {
            $actor = $options['actor'] ?? null;
            if (! array_key_exists('actor', $options)) {
                try {
                    $actor = auth()->user();
                } catch (Throwable) {
                    $actor = null;
                }
            }

            $tenantId = $options['tenant_id'] ?? $this->resolveTenantId($subject);

            $ip = null;
            $userAgent = null;
            $url = null;
            try {
                if (app()->bound('request')) {
                    $request = request();
                    if ($request instanceof \Illuminate\Http\Request) {
                        $ip = $request->ip();
                        $rawAgent = $request->userAgent();
                        $userAgent = is_string($rawAgent) && $rawAgent !== '' ? Str::limit($rawAgent, 500, '') : null;
                        $rawUrl = $request->fullUrl();
                        $url = is_string($rawUrl) && $rawUrl !== '' ? Str::limit($rawUrl, 2048, '') : null;
                    }
                }
            } catch (Throwable) {
                // Request metadata is best-effort only.
            }

            AuditLog::create([
                'tenant_id' => $tenantId,
                'user_id' => $actor?->getKey(),
                'actor_name' => $actor?->name,
                'actor_role' => $actor?->role,
                'event' => $event,
                'auditable_type' => $subject?->getMorphClass(),
                'auditable_id' => $subject?->getKey(),
                'auditable_label' => $options['label'] ?? ($subject !== null ? $this->labelFor($subject) : null),
                'old_values' => $old === [] ? null : $old,
                'new_values' => $new === [] ? null : $new,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'url' => $url,
            ]);
        } catch (Throwable $e) {
            $this->logFailure($event, $e);
        }
    }

    private function logFailure(string $event, Throwable $e): void
    {
        try {
            Log::warning('audit_log_write_failed', ['event' => $event, 'error' => $e->getMessage()]);
        } catch (Throwable) {
            // Never let audit/logging failures escape.
        }
    }

    private function resolveTenantId(?Model $subject): ?int
    {
        if ($subject instanceof Tenant) {
            return (int) $subject->getKey();
        }

        if ($subject !== null && array_key_exists('tenant_id', $subject->getAttributes())) {
            $value = $subject->getAttribute('tenant_id');

            return $value !== null ? (int) $value : null;
        }

        return app(TenantContext::class)->id();
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    private function extractValues(Model $model, array $keys, bool $original): array
    {
        $hidden = $model->getHidden();
        $values = [];

        foreach ($keys as $key) {
            if ($this->isIgnored($key)) {
                continue;
            }

            if ($this->isSensitive($key)) {
                // Never read the raw/decrypted value; only mark the field as
                // changed when the stored attribute is actually non-null.
                if ($this->hasRawValue($model, $key, $original)) {
                    $values[$key] = self::REDACTED;
                }
                continue;
            }

            if (in_array($key, $hidden, true)) {
                continue;
            }

            $value = $original ? $model->getOriginal($key) : $model->getAttribute($key);
            $values[$key] = $this->normalize($value);
        }

        return $values;
    }

    /**
     * @param  array<string|int, mixed>  $values
     * @return array<string|int, mixed>
     */
    private function redactArray(array $values): array
    {
        $out = [];
        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitive($key)) {
                $out[$key] = self::REDACTED;
                continue;
            }
            $out[$key] = is_array($value) ? $this->redactArray($value) : $this->normalize($value);
        }

        return $out;
    }

    private function normalize(mixed $value): mixed
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_string($value)) {
            return mb_strlen($value) > 2000 ? mb_substr($value, 0, 2000) . '…' : $value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && $this->isSensitive($key)) {
                    $out[$key] = self::REDACTED;
                    continue;
                }
                $out[$key] = $this->normalize($item);
            }
            $encoded = json_encode($out, JSON_UNESCAPED_UNICODE);
            if ($encoded !== false && strlen($encoded) > 5000) {
                return ['_truncated' => true, '_bytes' => strlen($encoded)];
            }

            return $out;
        }

        if ($value instanceof \Stringable) {
            return $this->normalize((string) $value);
        }

        if (is_object($value)) {
            return get_class($value);
        }

        return $value;
    }

    private function labelFor(Model $model): string
    {
        foreach (['name', 'profile_name', 'subject', 'invoice_number', 'number', 'title', 'phone', 'slug'] as $field) {
            $value = $model->getAttribute($field);
            if (is_scalar($value) && trim((string) $value) !== '') {
                return Str::limit(trim((string) $value), 200, '…');
            }
        }

        return class_basename($model) . ' #' . $model->getKey();
    }

    private function isIgnored(string $key): bool
    {
        return in_array($key, self::IGNORED_ATTRIBUTES, true);
    }

    /**
     * Check presence without triggering casts, so encrypted/secret values are
     * never decrypted just to build an audit row.
     */
    private function hasRawValue(Model $model, string $key, bool $original): bool
    {
        $raw = $original
            ? $model->getRawOriginal($key)
            : ($model->getAttributes()[$key] ?? null);

        return $raw !== null;
    }

    private function isSensitive(string $key): bool
    {
        return preg_match(self::SENSITIVE_KEY_PATTERN, $key) === 1;
    }
}
