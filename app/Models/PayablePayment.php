<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PayablePayment extends Model
{
    use Auditable, BelongsToTenant;

    public const KIND_PAYABLE = 'payable';
    public const KIND_REFUND = 'refund';

    public const METHODS = ['cash', 'upi', 'bank', 'cheque'];

    protected $fillable = [
        'payee_type', 'payee_id', 'kind', 'amount_paise',
        'method', 'paid_on', 'reference', 'notes',
    ];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount_paise' => 'integer'];
    }

    public function payee(): MorphTo
    {
        return $this->morphTo();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PayableAllocation::class);
    }

    /** Unallocated part (advance-to-payee for kind=payable). */
    public function unallocatedPaise(): int
    {
        return max(0, $this->amount_paise - (int) $this->allocations()->sum('amount_paise'));
    }
}
