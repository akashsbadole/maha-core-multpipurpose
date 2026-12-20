<?php

namespace App\Transport\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleMaintenance extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'transport_vehicle_maintenance';

    public const KINDS = ['service', 'tyre', 'repair', 'other'];

    protected $fillable = ['vehicle_id', 'on_date', 'kind', 'label', 'cost_paise', 'notes'];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'cost_paise' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
