<?php

namespace App\Support;

use App\Services\AuditLogger;

/**
 * Marks an Eloquent model as auditable. The trait hooks into the built-in
 * created/updated/deleted events so every write is recorded in audit_logs
 * with the tenant, acting user, and redacted changed values.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model): void {
            app(AuditLogger::class)->recordModelEvent('created', $model);
        });

        static::updated(function ($model): void {
            app(AuditLogger::class)->recordModelEvent('updated', $model);
        });

        static::deleted(function ($model): void {
            app(AuditLogger::class)->recordModelEvent('deleted', $model);
        });
    }
}
