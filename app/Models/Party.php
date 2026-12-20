<?php

namespace App\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A customer / member / flat owner — anyone who owes the business money. */
class Party extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'parties';

    protected $fillable = ['name', 'phone', 'address', 'gstin', 'state_code', 'opening_balance_paise', 'notes', 'birth_date'];

    protected function casts(): array
    {
        return ['opening_balance_paise' => 'integer', 'birth_date' => 'date'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    /** Adds balance_paise: opening + billed (non-void) - received + advance refunds. Positive = customer owes us. */
    public function scopeWithBalance(Builder $query): Builder
    {
        $refundSql = '';
        $bindings = [Invoice::STATUS_VOID];

        // Guarded so core-only installs without the Phase-0 migration still work.
        if (\Illuminate\Support\Facades\Schema::hasTable('payable_payments')) {
            $refundSql = ' + COALESCE((select sum(pp.amount_paise) from payable_payments pp where pp.payee_type = ? and pp.payee_id = parties.id and pp.kind = ?), 0)';
            $bindings[] = self::class;
            $bindings[] = PayablePayment::KIND_REFUND;
        }

        return $query->select('parties.*')->selectRaw(
            '(parties.opening_balance_paise'
            . ' + COALESCE((select sum(i.total_paise) from invoices i where i.party_id = parties.id and i.status <> ?), 0)'
            . ' - COALESCE((select sum(p.amount_paise) from payments p where p.party_id = parties.id), 0)'
            . $refundSql
            . ') as balance_paise',
            $bindings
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

    /** Salon customer notes (empty relation for other business types). */
    public function customerNotes(): HasMany
    {
        return $this->hasMany(\App\Salon\Models\CustomerNote::class);
    }
}
