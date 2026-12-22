<?php

namespace App\Clinic\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'patient_id', 'doctor_id', 'department_id', 'appointment_date', 'time', 'token',
        'status', 'reason', 'reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'reminded_at' => 'datetime',
            'token' => 'integer',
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

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
