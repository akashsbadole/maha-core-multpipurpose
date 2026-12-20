<?php

namespace App\Events\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'events_schedules';

    protected $fillable = ['booking_id', 'due_on', 'amount_paise', 'invoice_id', 'label'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'amount_paise' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
