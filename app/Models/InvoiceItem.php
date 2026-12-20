<?php

namespace App\Models;

use App\Support\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Reachable only through its (tenant-scoped) invoice. */
class InvoiceItem extends Model
{
    use Auditable;

    protected $fillable = [
        'description', 'hsn_sac_code', 'qty', 'unit', 'rate_paise', 'mrp_paise', 'gst_rate',
        'amount_paise', 'tax_paise', 'cgst_paise', 'sgst_paise', 'igst_paise',
    ];

    protected function casts(): array
    {
        return [
            'rate_paise' => 'integer',
            'mrp_paise' => 'integer',
            'amount_paise' => 'integer',
            'tax_paise' => 'integer',
            'cgst_paise' => 'integer',
            'sgst_paise' => 'integer',
            'igst_paise' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
