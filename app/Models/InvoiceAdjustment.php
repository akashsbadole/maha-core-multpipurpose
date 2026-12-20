<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceAdjustment extends Model
{
    use Auditable, BelongsToTenant;

    public const REASONS = ['discount', 'write_off', 'cancellation', 'loyalty', 'scholarship', 'cash_discount', 'correction'];

    protected $fillable = ['invoice_id', 'amount_paise', 'reason', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['amount_paise' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
