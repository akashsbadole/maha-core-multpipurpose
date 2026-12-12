<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model): void {
            $id = app(TenantContext::class)->id();

            if ($id === null) {
                throw new LogicException('No active tenant while creating ' . static::class . '.');
            }

            // Always forced from context, never from request input.
            $model->setAttribute('tenant_id', $id);
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
