<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use Auditable, BelongsToTenant;

    public const METHODS = ['cash', 'upi', 'bank', 'cheque'];

    protected $fillable = ['party_id', 'amount_paise', 'method', 'reference', 'paid_on', 'notes'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount_paise' => 'integer'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
