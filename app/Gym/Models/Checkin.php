<?php

namespace App\Gym\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Checkin extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'gym_checkins';

    protected $fillable = ['membership_id', 'checked_in_at', 'checked_in_on'];

    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime', 'checked_in_on' => 'date'];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }
}
