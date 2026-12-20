<?php

namespace App\Transport\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'transport_trips';

    public const STATUSES = ['loading', 'in_transit', 'empty', 'completed'];

    public const STATUS_LOADING = 'loading';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_EMPTY = 'empty';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = ['vehicle_id', 'driver_id', 'started_on', 'status', 'route_note', 'distance_km', 'fuel_litres'];

    protected function casts(): array
    {
        return ['started_on' => 'date'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function lrs(): HasMany
    {
        return $this->hasMany(Lr::class, 'trip_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(TripExpense::class, 'trip_id');
    }
}
