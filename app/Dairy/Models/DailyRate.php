<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyRate extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_rates';

    protected $fillable = [
        'on_date', 'commodity_id', 'rate_paise_per_kg', 'hamali_paise_per_kg', 'commission_pct',
    ];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'rate_paise_per_kg' => 'integer', 'hamali_paise_per_kg' => 'integer'];
    }

    public function commodity(): BelongsTo
    {
        return $this->belongsTo(Commodity::class, 'commodity_id');
    }
}
