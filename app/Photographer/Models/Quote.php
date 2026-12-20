<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    use Auditable, BelongsToTenant;

    public const STATUSES = ['draft', 'sent', 'accepted'];

    protected $table = 'photo_quotes';

    protected $fillable = ['booking_id', 'status'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('id');
    }

    /** Total in paise (GST-exclusive, mirroring InvoiceCalculator rounding per line). */
    public function totalPaise(): int
    {
        $total = 0;

        foreach ($this->lines as $line) {
            $amount = (int) round((float) $line->qty * (int) $line->rate_paise);
            $tax = (int) round($amount * (float) $line->gst_rate / 100);
            $total += $amount + $tax;
        }

        return $total;
    }
}
