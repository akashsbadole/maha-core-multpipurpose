<?php

namespace App\DrivingSchool\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'driving_students';

    protected $fillable = ['party_id', 'registered_on'];

    protected function casts(): array
    {
        return ['registered_on' => 'date'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function licenseMilestones(): HasMany
    {
        return $this->hasMany(LicenseMilestone::class, 'student_id');
    }
}
