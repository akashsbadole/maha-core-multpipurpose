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

class Property extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'broker_properties';

    public const KINDS = ['sale', 'rent'];
    public const STATUSES = ['available', 'under_offer', 'closed'];

    protected $fillable = [
        'owner_name', 'owner_phone', 'title', 'locality', 'bhk', 'size_sqft',
        'price_paise', 'kind', 'photo_url', 'status',
    ];

    protected function casts(): array
    {
        return ['price_paise' => 'integer'];
    }

    protected function ownerPhone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('status', 'available');
    }

    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(Lead::class, 'broker_lead_properties', 'property_id', 'lead_id')->withTimestamps();
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'property_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class, 'property_id');
    }
}
