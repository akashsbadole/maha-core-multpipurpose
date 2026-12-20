<?php

namespace App\Agri\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Target extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'agri_targets';

    protected $fillable = [
        'company_party_id', 'season_id', 'category', 'target_qty', 'target_amount_paise', 'scheme_notes',
    ];

    protected function casts(): array
    {
        return ['target_amount_paise' => 'integer'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'company_party_id');
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class, 'season_id');
    }
}
