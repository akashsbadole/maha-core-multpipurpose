<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNote extends Model
{
    use BelongsToTenant;

    protected $fillable = ['invoice_id', 'number', 'issue_date', 'amount_paise', 'reason'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'amount_paise' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
