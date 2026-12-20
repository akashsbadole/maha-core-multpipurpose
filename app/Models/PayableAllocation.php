<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayableAllocation extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['payable_payment_id', 'payable_id', 'amount_paise'];

    protected function casts(): array
    {
        return ['amount_paise' => 'integer'];
    }

    public function payablePayment(): BelongsTo
    {
        return $this->belongsTo(PayablePayment::class);
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }
}
