<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gear extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'photo_gear';

    public const STATUSES = ['available', 'issued', 'maintenance'];

    protected $fillable = ['name', 'status', 'assigned_booking_id', 'note'];

    public function assignedBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'assigned_booking_id');
    }
}
