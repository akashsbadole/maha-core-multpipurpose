<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deduction extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_deductions';

    public const KINDS = ['feed', 'advance', 'vet', 'other'];

    protected $fillable = ['cycle_id', 'kind', 'label', 'amount_paise'];

    protected function casts(): array
    {
        return ['amount_paise' => 'integer'];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class, 'cycle_id');
    }
}
