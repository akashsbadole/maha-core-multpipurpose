<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RateLine extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_rate_lines';

    protected $fillable = ['chart_id', 'fat_min', 'fat_max', 'snf_min', 'snf_max', 'rate_paise_per_litre'];

    protected function casts(): array
    {
        return ['rate_paise_per_litre' => 'integer'];
    }

    public function chart(): BelongsTo
    {
        return $this->belongsTo(RateChart::class, 'chart_id');
    }

    public function toBandArray(): array
    {
        return [
            'fat_min' => (string) $this->fat_min, 'fat_max' => (string) $this->fat_max,
            'snf_min' => $this->snf_min !== null ? (string) $this->snf_min : null,
            'snf_max' => $this->snf_max !== null ? (string) $this->snf_max : null,
            'rate_paise_per_litre' => (int) $this->rate_paise_per_litre,
        ];
    }
}
