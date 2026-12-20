<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Models\Payable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_expenses';

    protected $fillable = [
        'project_id', 'head', 'vendor_party_id', 'label', 'amount_paise',
        'spent_on', 'payable_id', 'bill_photo_path',
    ];

    protected function casts(): array
    {
        return ['spent_on' => 'date', 'amount_paise' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'vendor_party_id');
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }

    public function isPaid(): bool
    {
        return $this->payable !== null && $this->payable->isSettled();
    }
}
