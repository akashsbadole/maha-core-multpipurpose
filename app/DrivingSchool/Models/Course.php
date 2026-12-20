<?php

namespace App\DrivingSchool\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'driving_courses';

    protected $fillable = ['name', 'included_lessons', 'validity_days', 'price_paise', 'gst_rate', 'sac_code', 'active'];

    protected function casts(): array
    {
        return [
            'included_lessons' => 'integer',
            'validity_days' => 'integer',
            'price_paise' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'course_id');
    }
}
