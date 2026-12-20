<?php

namespace App\Events\Models;

use App\Support\Auditable;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'events_quotes';

    public const STATUSES = ['draft', 'sent', 'accepted'];

    protected $fillable = ['booking_id', 'status'];

    /** Computed total (never stored): GST-exclusive, same maths as invoices. */
    public function totalPaise(): int
    {
        $lines = $this->lines()->orderBy('id')->get()
            ->map(fn (QuoteLine $l) => [
                'description' => $l->description,
                'qty' => $l->qty,
                'rate' => Money::rupees((int) $l->rate_paise),
                'gst_rate' => $l->gst_rate,
            ])->all();

        if ($lines === []) {
            return 0;
        }

        return InvoiceCalculator::calculate($lines)['total_paise'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class, 'quote_id')->orderBy('id');
    }
}
