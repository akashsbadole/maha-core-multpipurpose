<?php

namespace App\Transport\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lr extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'transport_lrs';

    public const FREIGHT_TYPES = ['paid', 'to_pay', 'to_be_billed'];

    public const FREIGHT_PAID = 'paid';
    public const FREIGHT_TO_PAY = 'to_pay';
    public const FREIGHT_TO_BE_BILLED = 'to_be_billed';

    protected $fillable = [
        'number', 'eway_bill_no', 'pod_photo_path', 'lr_date', 'trip_id', 'consignor_party_id', 'consignee_name', 'consignee_party_id',
        'from_place', 'to_place', 'goods_desc', 'packages', 'weight_kg', 'freight_paise',
        'freight_type', 'loading_paise', 'detention_paise', 'gst_rate', 'delivered_on', 'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'lr_date' => 'date',
            'delivered_on' => 'date',
            'packages' => 'integer',
            'weight_kg' => 'float',
            'freight_paise' => 'integer',
            'loading_paise' => 'integer',
            'detention_paise' => 'integer',
            'gst_rate' => 'decimal:2',
        ];
    }

    /** freight + loading + detention, all in paise. */
    public function totalPaise(): int
    {
        return (int) $this->freight_paise + (int) $this->loading_paise + (int) $this->detention_paise;
    }

    public function isDelivered(): bool
    {
        return $this->delivered_on !== null;
    }

    /** LRs whose freight is still to be collected / billed (the pending page). */
    public function scopePending(Builder $q): Builder
    {
        return $q->where(function ($q) {
            $q->where(fn ($q) => $q->where('freight_type', self::FREIGHT_TO_PAY)->whereNull('delivered_on'))
                ->orWhere(fn ($q) => $q->where('freight_type', self::FREIGHT_TO_BE_BILLED)->whereNull('invoice_id'));
        });
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function consignorParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'consignor_party_id');
    }

    public function consigneeParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'consignee_party_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
