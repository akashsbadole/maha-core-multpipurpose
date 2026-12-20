<?php

namespace App\Transport\Models;

use App\Support\Auditable;
use App\Models\Payable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripExpense extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'transport_expenses';

    public const KINDS = ['diesel', 'toll', 'other', 'loading'];

    protected $fillable = ['trip_id', 'kind', 'label', 'amount_paise', 'spent_on', 'payable_id'];

    protected function casts(): array
    {
        return ['spent_on' => 'date', 'amount_paise' => 'integer'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class, 'payable_id');
    }
}
