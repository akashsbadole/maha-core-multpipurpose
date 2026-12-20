<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Models\Payable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'photo_expenses';

    protected $fillable = ['booking_id', 'label', 'amount_paise', 'payable_id', 'spent_on'];

    protected function casts(): array
    {
        return ['amount_paise' => 'integer', 'spent_on' => 'date'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }
}
