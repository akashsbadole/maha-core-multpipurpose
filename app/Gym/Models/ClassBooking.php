<?php

namespace App\Gym\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassBooking extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'gym_class_bookings';

    protected $fillable = ['class_id', 'membership_id', 'on_date'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }

    public function gymClass(): BelongsTo
    {
        return $this->belongsTo(GymClass::class, 'class_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }
}
