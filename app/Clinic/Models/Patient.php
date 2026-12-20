<?php

namespace App\Clinic\Models;

use App\Support\Auditable;
use App\Clinic\Support\PatientAge;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use Auditable, BelongsToTenant;

    public const SEX = ['male', 'female', 'other'];

    protected $fillable = ['party_id', 'birth_year', 'sex', 'allergies'];

    protected function age(): Attribute
    {
        return Attribute::get(fn () => PatientAge::ageFromBirthYear($this->birth_year, (int) now()->format('Y')));
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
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
