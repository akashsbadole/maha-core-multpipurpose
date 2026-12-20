<?php

namespace App\Agri\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'agri_products';

    public const CATEGORIES = ['seed', 'fertiliser', 'pesticide', 'equipment'];

    protected $fillable = [
        'name', 'category', 'batch_no', 'expiry_on', 'gst_rate', 'rate_paise', 'qty_in_stock', 'active',
    ];

    protected function casts(): array
    {
        return ['expiry_on' => 'date', 'rate_paise' => 'integer', 'active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'product_id');
    }

    public function isExpired(): bool
    {
        return $this->expiry_on !== null && $this->expiry_on->toDateString() < today()->toDateString();
    }
}
