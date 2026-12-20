<?php

namespace App\Society\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ChargeHead extends Model
{
    use Auditable, BelongsToTenant;

    public const TYPES = ['fixed', 'per_sqft'];

    protected $fillable = ['name', 'calc_type', 'amount_paise', 'gst_rate', 'active'];

    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'active' => 'boolean'];
    }
}
