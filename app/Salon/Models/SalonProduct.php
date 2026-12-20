<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalonProduct extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_products';

    protected $fillable = ['name', 'price_paise', 'gst_rate', 'qty_in_stock', 'active'];

    protected function casts(): array
    {
        return ['price_paise' => 'integer', 'active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalonLine::class, 'product_id');
    }
}
