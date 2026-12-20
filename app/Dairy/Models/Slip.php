<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Slip extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_slips';

    protected $fillable = [
        'farmer_party_id', 'buyer_party_id', 'commodity_id', 'on_date', 'gross_kg', 'tare_kg',
        'net_kg', 'rate_paise_per_kg', 'amount_paise', 'hamali_paise', 'commission_paise', 'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'on_date' => 'date', 'rate_paise_per_kg' => 'integer', 'amount_paise' => 'integer',
            'hamali_paise' => 'integer', 'commission_paise' => 'integer',
        ];
    }

    /** What the farmer is owed for this slip after hamali + commission. */
    public function farmerPayablePaise(): int
    {
        return max(0, (int) $this->amount_paise - (int) $this->hamali_paise - (int) $this->commission_paise);
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'farmer_party_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'buyer_party_id');
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class, 'commodity_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
