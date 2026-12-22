<?php

namespace App\Clinic\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visit extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'patient_id', 'doctor_id', 'department_id', 'appointment_id', 'visited_on',
        'complaints', 'diagnosis', 'prescription', 'advice', 'follow_up_on', 'follow_up_status',
        'fee_paise', 'consultation_fee_paise', 'gst_rate', 'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'visited_on' => 'date',
            'follow_up_on' => 'date',
            'fee_paise' => 'integer',
            'consultation_fee_paise' => 'integer',
            'gst_rate' => 'decimal:2',
            'doctor_id' => 'integer',
            'department_id' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(VisitService::class);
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
