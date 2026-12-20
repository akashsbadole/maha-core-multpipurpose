<?php

namespace App\Pharmacy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Batch extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['product_id', 'batch_no', 'expiry_date', 'mrp_paise', 'purchase_paise', 'qty_in_stock'];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'mrp_paise' => 'integer',
            'purchase_paise' => 'integer',
            'qty_in_stock' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
