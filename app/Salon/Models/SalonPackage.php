<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalonPackage extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_packages';

    protected $fillable = [
        'party_id', 'name', 'total_sessions', 'sessions_used', 'price_paise', 'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'total_sessions' => 'integer',
            'sessions_used' => 'integer',
            'price_paise' => 'integer',
        ];
    }

    protected function remainingSessions(): Attribute
    {
        return Attribute::get(fn () => max(0, (int) $this->total_sessions - (int) $this->sessions_used));
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalonLine::class, 'prepaid_package_id');
    }
}
