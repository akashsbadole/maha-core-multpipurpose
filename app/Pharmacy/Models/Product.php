<?php

namespace App\Pharmacy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use Auditable, BelongsToTenant;

    public const UNITS = ['strip', 'bottle', 'tube', 'box', 'vial', 'pcs'];

    protected $fillable = ['name', 'unit', 'gst_rate', 'reorder_level', 'active'];

    protected function casts(): array
    {
        return ['reorder_level' => 'integer', 'active' => 'boolean'];
    }

    /** Adds stock (sellable = not expired) and the MRP of the batch FEFO would sell next. */
    public function scopeWithStock(Builder $q): Builder
    {
        $today = today()->toDateString();

        return $q->select('products.*')
            ->selectRaw('(select COALESCE(sum(b.qty_in_stock), 0) from batches b where b.product_id = products.id and b.expiry_date >= ?) as stock', [$today])
            ->selectRaw('(select b2.mrp_paise from batches b2 where b2.product_id = products.id and b2.qty_in_stock > 0 and b2.expiry_date >= ? order by b2.expiry_date, b2.id limit 1) as next_mrp_paise', [$today]);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
