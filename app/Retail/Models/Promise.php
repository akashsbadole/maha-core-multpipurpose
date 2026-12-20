<?php

namespace App\Retail\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Customer promised to pay on this date" — the core of udhari follow-up. */
class Promise extends Model
{
    use Auditable, BelongsToTenant;

    public const STATUS_PENDING = 'pending';

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var array<int,string> */
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_FULFILLED, self::STATUS_CANCELLED];

    protected $table = 'promises';

    protected $fillable = ['party_id', 'promised_on', 'note', 'status', 'fulfilled_at'];

    protected function casts(): array
    {
        return ['promised_on' => 'date', 'fulfilled_at' => 'datetime'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function scopePending(Builder $query): Builder
    {
        // Legacy rows created before the status column may read back as null; treat them as pending.
        return $query->where(fn (Builder $q) => $q->where('status', self::STATUS_PENDING)->orWhereNull('status'));
    }

    public function scopeFulfilled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FULFILLED);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public function isPending(): bool
    {
        return ($this->status ?? self::STATUS_PENDING) === self::STATUS_PENDING;
    }
}
