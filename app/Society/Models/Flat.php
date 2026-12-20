<?php

namespace App\Society\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Flat extends Model
{
    use Auditable, BelongsToTenant;

    public const OCCUPANCY = ['owner', 'tenant', 'vacant'];

    protected $fillable = ['wing', 'number', 'area_sqft', 'party_id', 'occupancy'];

    protected function casts(): array
    {
        return ['area_sqft' => 'float'];
    }

    /** "A-101", or just "101" when the society has no wings. */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->wing !== '' ? $this->wing . '-' . $this->number : $this->number);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('flats.wing')->orderByRaw('LENGTH(flats.number)')->orderBy('flats.number');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function maintenanceBills(): HasMany
    {
        return $this->hasMany(MaintenanceBill::class);
    }
}
