<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payable extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'payee_type', 'payee_id', 'source_type', 'source_id',
        'amount_paise', 'paid_paise', 'due_on', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount_paise' => 'integer', 'paid_paise' => 'integer',
            'due_on' => 'date',
        ];
    }

    public function duePaise(): int
    {
        return max(0, $this->amount_paise - $this->paid_paise);
    }

    public function isSettled(): bool
    {
        return $this->paid_paise >= $this->amount_paise;
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereColumn('paid_paise', '<', 'amount_paise');
    }

    public function scopeForPayee(Builder $q, string $type, int $id): Builder
    {
        return $q->where('payee_type', $type)->where('payee_id', $id);
    }

    public function payee(): MorphTo
    {
        return $this->morphTo();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PayableAllocation::class);
    }
}
