<?php

namespace App\Tailor\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fabric extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'tailor_fabrics';

    protected $fillable = ['name', 'qty_meters', 'rate_paise_per_meter'];

    protected function casts(): array
    {
        return ['rate_paise_per_meter' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'fabric_id');
    }
}
