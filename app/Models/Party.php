<?php

namespace App\Models;

use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A customer / member / flat owner — anyone who owes the business money. */
class Party extends Model
{
    use BelongsToTenant;

    protected $table = 'parties';

    protected $fillable = ['name', 'phone', 'address', 'gstin', 'opening_balance_paise', 'notes'];

    protected function casts(): array
    {
        return ['opening_balance_paise' => 'integer'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    /** Adds balance_paise: opening + billed (non-void) - received. Positive = customer owes us. */
    public function scopeWithBalance(Builder $query): Builder
    {
        return $query->select('parties.*')->selectRaw(
            '(parties.opening_balance_paise'
            . ' + COALESCE((select sum(i.total_paise) from invoices i where i.party_id = parties.id and i.status <> ?), 0)'
            . ' - COALESCE((select sum(p.amount_paise) from payments p where p.party_id = parties.id), 0)'
            . ') as balance_paise',
            [Invoice::STATUS_VOID]
        );
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
