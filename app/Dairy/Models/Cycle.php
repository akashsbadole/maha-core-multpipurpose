<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Models\Payable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cycle extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_cycles';

    protected $fillable = [
        'farmer_party_id', 'from_on', 'to_on', 'gross_paise', 'net_payable_paise', 'payable_id', 'bonus_pct', 'bonus_paise',
    ];

    protected function casts(): array
    {
        return [
            'from_on' => 'date', 'to_on' => 'date',
            'gross_paise' => 'integer', 'net_payable_paise' => 'integer', 'bonus_paise' => 'integer',
        ];
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'farmer_party_id');
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class, 'cycle_id');
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }

    public function paidPaise(): int
    {
        return (int) ($this->payable?->paid_paise ?? 0);
    }

    public function isPaid(): bool
    {
        return $this->payable !== null && $this->payable->isSettled();
    }
}
