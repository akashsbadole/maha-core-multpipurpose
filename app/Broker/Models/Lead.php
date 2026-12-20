<?php

namespace App\Broker\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'broker_leads';

    public const STAGES = ['new', 'contacted', 'visit_scheduled', 'visited', 'negotiation', 'closed', 'lost'];
    public const INTENTS = ['buy', 'rent'];

    protected $fillable = [
        'name', 'phone', 'source', 'assigned_agent', 'intent', 'budget_min_paise', 'budget_max_paise',
        'locality', 'bhk', 'notes', 'stage', 'lost_reason', 'next_follow_up_on',
    ];

    protected function casts(): array
    {
        return [
            'budget_min_paise' => 'integer', 'budget_max_paise' => 'integer',
            'next_follow_up_on' => 'date',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    public function scopeDue(Builder $q, string $date): Builder
    {
        return $q->whereDate('next_follow_up_on', '<=', $date)
            ->whereNotIn('stage', ['closed', 'lost']);
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'broker_lead_properties', 'lead_id', 'property_id')->withTimestamps();
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'lead_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class, 'lead_id');
    }
}
