<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assignment extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'photo_assignments';

    protected $fillable = ['booking_id', 'crew_id', 'role', 'payout_paise'];

    protected function casts(): array
    {
        return ['payout_paise' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function crew(): BelongsTo
    {
        return $this->belongsTo(Crew::class, 'crew_id');
    }
}
