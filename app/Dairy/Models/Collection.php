<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Collection extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_collections';

    public const SESSIONS = ['morning', 'evening'];

    protected $fillable = [
        'farmer_party_id', 'on_date', 'session', 'litres', 'fat_pct', 'snf_pct',
        'rate_paise_per_litre', 'amount_paise',
    ];

    protected function casts(): array
    {
        return [
            'on_date' => 'date', 'rate_paise_per_litre' => 'integer', 'amount_paise' => 'integer',
        ];
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'farmer_party_id');
    }
}
