<?php

namespace App\DrivingSchool\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'driving_vehicles';

    protected $fillable = ['registration_number', 'description', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'vehicle_id');
    }
}
