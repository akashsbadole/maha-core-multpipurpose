<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalonLine extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_lines';

    protected $fillable = [
        'appointment_id', 'service_id', 'description', 'price_paise', 'gst_rate', 'staff_id', 'prepaid_package_id', 'product_id', 'qty',
    ];

    protected function casts(): array
    {
        return ['price_paise' => 'integer'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(SalonService::class, 'service_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function prepaidPackage(): BelongsTo
    {
        return $this->belongsTo(SalonPackage::class, 'prepaid_package_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(SalonProduct::class, 'product_id');
    }
}
