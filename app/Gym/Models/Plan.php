<?php

namespace App\Gym\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'gym_plans';

    protected $fillable = ['name', 'duration_months', 'price_paise', 'joining_fee_paise', 'gst_rate', 'active'];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer', 'price_paise' => 'integer',
            'joining_fee_paise' => 'integer', 'active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'plan_id');
    }
}
