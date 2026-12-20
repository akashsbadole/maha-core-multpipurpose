<?php

namespace App\Transport\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'transport_vehicles';

    /** Date columns shown on the document-alerts page. */
    public const DOC_FIELDS = ['insurance_on', 'fitness_on', 'permit_on', 'puc_on'];

    protected $fillable = [
        'registration', 'kind', 'insurance_on', 'fitness_on', 'permit_on', 'puc_on', 'active',
    ];

    protected function casts(): array
    {
        return [
            'insurance_on' => 'date',
            'fitness_on' => 'date',
            'permit_on' => 'date',
            'puc_on' => 'date',
            'active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('transport_vehicles.active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('transport_vehicles.registration');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'vehicle_id');
    }

    public function todaysTrips(): HasMany
    {
        return $this->trips()->whereDate('started_on', today()->toDateString())->orderByDesc('id');
    }
}
