<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use Auditable, BelongsToTenant, HasFactory;

    protected $fillable = [
        'name',
        'category',
        'description',
        'hsn_sac_code',
        'unit',
        'rate_paise',
        'gst_percent',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rate_paise' => 'integer',
            'gst_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
