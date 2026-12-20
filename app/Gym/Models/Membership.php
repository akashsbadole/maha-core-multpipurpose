<?php

namespace App\Gym\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'gym_memberships';

    protected $fillable = [
        'party_id', 'plan_id', 'price_paise', 'joining_fee_paise', 'gst_rate',
        'start_on', 'end_on', 'frozen_days_total', 'invoice_id', 'referred_by_party_id', 'trainer_name',
    ];

    protected function casts(): array
    {
        return [
            'start_on' => 'date', 'end_on' => 'date',
            'price_paise' => 'integer', 'joining_fee_paise' => 'integer',
            'frozen_days_total' => 'integer',
        ];
    }

    public function isActiveOn($date): bool
    {
        $d = $date instanceof \DateTimeInterface ? $date : new \DateTimeImmutable((string) $date);

        return $this->start_on->toDateString() <= $d->format('Y-m-d')
            && $d->format('Y-m-d') <= $this->end_on->toDateString();
    }

    public function isExpired(): bool
    {
        return $this->end_on->toDateString() < today()->toDateString();
    }

    public function scopeExpiringSoon(Builder $q, int $days = 7): Builder
    {
        return $q->whereDate('end_on', '>=', today())
            ->whereDate('end_on', '<=', today()->addDays($days));
    }

    public function scopeExpired(Builder $q): Builder
    {
        return $q->whereDate('end_on', '<', today());
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function freezes(): HasMany
    {
        return $this->hasMany(Freeze::class, 'membership_id');
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class, 'membership_id');
    }

    public function lastCheckinOn(): ?string
    {
        $row = $this->checkins()->orderByDesc('checked_in_on')->first();

        return $row?->checked_in_on?->toDateString();
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class, 'membership_id')->orderByDesc('on_date');
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'referred_by_party_id');
    }
}
