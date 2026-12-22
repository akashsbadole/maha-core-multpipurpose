<?php

namespace App\Clinic\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicService extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'clinic_services';

    protected $fillable = [
        'department_id', 'name', 'description', 'price_paise', 'gst_rate', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'department_id' => 'integer',
            'price_paise' => 'integer',
            'gst_rate' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function visitServices(): HasMany
    {
        return $this->hasMany(VisitService::class);
    }
}
