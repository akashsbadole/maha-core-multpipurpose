<?php

namespace App\Pharmacy\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refill extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['party_id', 'product_id', 'due_on', 'status', 'reminded_at'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'reminded_at' => 'datetime'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
