<?php

namespace App\Gym\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'gym_measurements';

    protected $fillable = ['membership_id', 'on_date', 'weight_kg', 'height_cm', 'notes'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }
}
