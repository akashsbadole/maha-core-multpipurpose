<?php

namespace App\Clinic\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitService extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'visit_id', 'clinic_service_id', 'name', 'price_paise', 'qty', 'gst_rate',
    ];

    protected function casts(): array
    {
        return [
            'clinic_service_id' => 'integer',
            'price_paise' => 'integer',
            'qty' => 'integer',
            'gst_rate' => 'decimal:2',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function clinicService(): BelongsTo
    {
        return $this->belongsTo(ClinicService::class);
    }
}
