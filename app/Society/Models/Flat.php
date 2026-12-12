<?php

namespace App\Society\Models;

use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Flat extends Model
{
    use BelongsToTenant;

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
}
