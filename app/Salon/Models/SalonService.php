<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalonService extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_services';

    protected $fillable = ['name', 'duration_minutes', 'price_paise', 'gst_rate', 'active'];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'price_paise' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalonLine::class, 'service_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
