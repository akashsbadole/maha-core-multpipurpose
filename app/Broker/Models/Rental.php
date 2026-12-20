<?php

namespace App\Broker\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rental extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'broker_rentals';

    protected $fillable = [
        'property_id', 'tenant_party_id', 'monthly_rent_paise', 'gst_rate', 'due_day', 'starts_on', 'last_paid_on', 'active',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rent_paise' => 'integer', 'due_day' => 'integer',
            'starts_on' => 'date', 'last_paid_on' => 'date', 'active' => 'boolean',
            'gst_rate' => 'decimal:2',
        ];
    }

    public function isDue(): bool
    {
        if (! $this->active) {
            return false;
        }
        $dueThisMonth = now()->startOfMonth()->setDay(min((int) $this->due_day, now()->daysInMonth));

        return now()->greaterThanOrEqualTo($dueThisMonth)
            && ($this->last_paid_on === null || $this->last_paid_on->lessThan($dueThisMonth));
    }

    public function scopeDue(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function tenantParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'tenant_party_id');
    }
}
