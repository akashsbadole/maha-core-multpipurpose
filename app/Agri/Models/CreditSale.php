<?php

namespace App\Agri\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditSale extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'agri_credit_sales';

    protected $fillable = [
        'invoice_id', 'season_id', 'expected_recovery_on', 'discount_pct', 'discount_until_on', 'promised_on',
    ];

    protected function casts(): array
    {
        return ['expected_recovery_on' => 'date', 'discount_until_on' => 'date', 'promised_on' => 'date'];
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereHas('invoice', fn (Builder $i) => $i->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]));
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class, 'season_id');
    }
}
