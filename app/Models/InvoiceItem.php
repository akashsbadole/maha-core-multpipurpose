<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Reachable only through its (tenant-scoped) invoice. */
class InvoiceItem extends Model
{
    protected $fillable = ['description', 'qty', 'rate_paise', 'gst_rate', 'amount_paise', 'tax_paise'];

    protected function casts(): array
    {
        return [
            'rate_paise' => 'integer',
            'amount_paise' => 'integer',
            'tax_paise' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
