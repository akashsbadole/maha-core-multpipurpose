<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RateChart extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_rate_charts';

    protected $fillable = ['label', 'effective_from'];

    protected function casts(): array
    {
        return ['effective_from' => 'date'];
    }

    public function lines(): HasMany
    {
        // SNF-specific bands (snf_min set) must be tried before generic bands.
        return $this->hasMany(RateLine::class, 'chart_id')
            ->orderBy('fat_min')
            ->orderByRaw('snf_min IS NULL')
            ->orderBy('snf_min')
            ->orderBy('id');
    }
}
