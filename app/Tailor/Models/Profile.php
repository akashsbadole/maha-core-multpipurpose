<?php

namespace App\Tailor\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profile extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'tailor_profiles';

    protected $fillable = ['party_id', 'garment_type', 'fields', 'design_notes'];

    protected function casts(): array
    {
        return ['fields' => 'array'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'profile_id');
    }
}
