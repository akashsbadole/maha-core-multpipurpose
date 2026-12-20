<?php

namespace App\Events\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resource extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'events_resources';

    public const KINDS = ['hall', 'lawn', 'room'];

    protected $fillable = ['name', 'kind', 'capacity', 'active'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('events_resources.active', true);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'resource_id');
    }
}
