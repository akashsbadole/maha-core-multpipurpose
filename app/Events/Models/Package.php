<?php

namespace App\Events\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use BelongsToTenant;

    protected $table = 'events_packages';

    public const KINDS = ['catering', 'decor', 'hall'];

    protected $fillable = ['name', 'kind', 'price_paise', 'includes', 'active'];

    protected function casts(): array
    {
        return ['price_paise' => 'integer', 'active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }
}
