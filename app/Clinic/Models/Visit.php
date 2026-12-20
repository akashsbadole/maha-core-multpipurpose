<?php

namespace App\Clinic\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visit extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'patient_id', 'appointment_id', 'visited_on', 'complaints', 'diagnosis', 'prescription',
        'advice', 'follow_up_on', 'follow_up_status', 'fee_paise', 'gst_rate', 'invoice_id',
    ];

    protected function casts(): array
    {
        return ['visited_on' => 'date', 'follow_up_on' => 'date', 'fee_paise' => 'integer', 'gst_rate' => 'decimal:2'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
