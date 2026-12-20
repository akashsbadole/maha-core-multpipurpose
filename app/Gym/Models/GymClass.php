<?php

namespace App\Gym\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GymClass extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'gym_classes';

    protected $fillable = ['name', 'schedule_text', 'capacity'];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class, 'class_id');
    }
}
