<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorIssue extends Model
{
    public const STATUSES = ['unresolved', 'resolved', 'ignored'];

    protected $fillable = [
        'fingerprint', 'exception_class', 'message', 'context', 'trace', 'status',
        'occurrences', 'first_seen_at', 'last_seen_at', 'last_tenant_id', 'last_user_id', 'route_name',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'trace' => 'array',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'occurrences' => 'int',
        ];
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->where('status', 'unresolved');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'last_tenant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_user_id');
    }
}
