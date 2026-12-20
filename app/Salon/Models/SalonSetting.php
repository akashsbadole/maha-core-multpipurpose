<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SalonSetting extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_settings';

    protected $fillable = ['earn_points_per_rupee', 'redeem_paise_per_point', 'review_url'];

    protected function casts(): array
    {
        return [
            'earn_points_per_rupee' => 'integer',
            'redeem_paise_per_point' => 'integer',
        ];
    }
}
