<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'photo_packages';

    protected $fillable = ['name', 'price_paise', 'includes', 'gst_rate', 'active'];

    protected function casts(): array
    {
        return ['price_paise' => 'integer', 'active' => 'boolean'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'package_id');
    }
}
