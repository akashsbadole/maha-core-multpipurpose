<?php

namespace App\Retail\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use Auditable, BelongsToTenant;

    public const UNITS = ['pcs', 'kg', 'litre', 'box', 'dozen', 'metre'];

    protected $table = 'retail_items';

    protected $fillable = ['name', 'unit', 'rate_paise', 'gst_rate', 'active'];

    protected function casts(): array
    {
        return ['rate_paise' => 'integer', 'active' => 'boolean'];
    }
}
