<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareEntry extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_share_ledger';

    public const KINDS = ['buy', 'dividend', 'withdraw'];

    protected $fillable = ['farmer_party_id', 'kind', 'amount_paise', 'on_date', 'note'];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'amount_paise' => 'integer'];
    }

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'farmer_party_id');
    }

    public function signedPaise(): int
    {
        return $this->kind === 'withdraw' ? -(int) $this->amount_paise : (int) $this->amount_paise;
    }
}
