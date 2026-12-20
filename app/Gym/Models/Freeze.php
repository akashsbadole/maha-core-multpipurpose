<?php

namespace App\Gym\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Freeze extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'gym_freezes';

    protected $fillable = ['membership_id', 'from_on', 'days'];

    protected function casts(): array
    {
        return ['from_on' => 'date', 'days' => 'integer'];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }
}
