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

    protected $fillable = ['patient_id', 'appointment_date', 'time', 'token', 'status', 'reason', 'reminded_at'];
    protected function casts(): array
    {
        return ['appointment_date' => 'date', 'reminded_at' => 'datetime', 'token' => 'integer'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
