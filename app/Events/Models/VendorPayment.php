<?php

namespace App\Events\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Models\Payable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPayment extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'events_vendor_payments';

    protected $fillable = ['booking_id', 'vendor_party_id', 'label', 'amount_paise', 'paid_on', 'payable_id'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount_paise' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'vendor_party_id');
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }
}
