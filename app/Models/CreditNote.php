<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNote extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['invoice_id', 'number', 'issue_date', 'amount_paise', 'reason', 'status', 'refunded_at', 'refund_reference'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'amount_paise' => 'integer', 'refunded_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
