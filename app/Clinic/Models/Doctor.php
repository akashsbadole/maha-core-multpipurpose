<?php

namespace App\Clinic\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'department_id', 'name', 'specialization', 'qualification', 'registration_no',
        'phone', 'email', 'experience_years', 'consultation_fee_paise', 'bio', 'availability',
        'photo_path', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'department_id' => 'integer',
            'experience_years' => 'integer',
            'consultation_fee_paise' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
