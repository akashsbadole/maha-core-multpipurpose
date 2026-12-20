<?php

namespace App\Events\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'events_bookings';

    public const SLOTS = ['morning', 'evening', 'full_day'];
    public const STAGES = ['enquiry', 'tentative', 'confirmed', 'completed', 'cancelled'];
    public const BLOCKING_STAGES = ['tentative', 'confirmed', 'completed'];

    protected $fillable = [
        'party_id', 'resource_id', 'quote_id', 'title', 'event_kind', 'date_from', 'date_to',
        'slot', 'stage', 'hold_expires_on', 'deposit_paise', 'deposit_received_paise',
        'retained_pct', 'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date', 'date_to' => 'date', 'hold_expires_on' => 'date',
            'deposit_paise' => 'integer', 'deposit_received_paise' => 'integer',
        ];
    }

    public function isTentativeExpired(): bool
    {
        return $this->stage === 'tentative'
            && $this->hold_expires_on !== null
            && $this->hold_expires_on->toDateString() < today()->toDateString();
    }

    /** Stage consulted for calendar blocking: expired tentative holds no longer block. */
    public function blocksCalendar(): bool
    {
        if ($this->isTentativeExpired()) {
            return false;
        }

        return in_array($this->stage, self::BLOCKING_STAGES, true);
    }

    public function scopeBlocking(Builder $q): Builder
    {
        return $q->whereIn('stage', ['confirmed', 'completed'])
            ->orWhere(function (Builder $q) {
                $q->where('stage', 'tentative')
                    ->where(fn (Builder $q) => $q->whereNull('hold_expires_on')->orWhereDate('hold_expires_on', '>=', today()));
            });
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class, 'resource_id');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class, 'quote_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class, 'booking_id')->orderBy('id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'booking_id')->orderBy('due_on')->orderBy('id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function vendorPayments(): HasMany
    {
        return $this->hasMany(VendorPayment::class, 'booking_id')->orderByDesc('paid_on');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class, 'booking_id')->orderBy('id');
    }
}
