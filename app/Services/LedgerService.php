<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\PayablePayment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\Ledger;
use Illuminate\Support\Facades\Schema;

class LedgerService
{
    /** Current balance (positive = customer owes us). */
    public function balance(Party $party): int
    {
        $row = Party::withBalance()->whereKey($party->getKey())->first();

        return (int) ($row?->balance_paise ?? 0);
    }

    /** Money received but not yet matched to any invoice (net of advance refunds). */
    public function advance(Party $party): int
    {
        $received = (int) Payment::where('party_id', $party->id)->sum('amount_paise');
        $allocated = (int) PaymentAllocation::whereHas('payment', fn ($q) => $q->where('party_id', $party->id))
            ->sum('amount_paise');

        return max(0, $received - $allocated - $this->refunded($party));
    }

    /** Advance money already refunded to this party via outbound payments. */
    public function refunded(Party $party): int
    {
        if (! Schema::hasTable('payable_payments')) {
            return 0;
        }

        return (int) PayablePayment::where('payee_type', Party::class)
            ->where('payee_id', $party->id)
            ->where('kind', PayablePayment::KIND_REFUND)
            ->sum('amount_paise');
    }

    /** @return array{rows: array<int, array<string,mixed>>, closing_paise:int} */
    public function statement(Party $party): array
    {
        $entries = [];

        foreach (Invoice::where('party_id', $party->id)->where('status', '<>', Invoice::STATUS_VOID)->get() as $i) {
            $entries[] = [
                'date' => $i->issue_date->toDateString(), 'kind' => 'invoice',
                'id' => $i->id, 'label' => $i->number, 'amount_paise' => $i->total_paise,
            ];
        }

        foreach (Payment::where('party_id', $party->id)->get() as $p) {
            $entries[] = [
                'date' => $p->paid_on->toDateString(), 'kind' => 'payment', 'id' => $p->id,
                'label' => strtoupper($p->method) . ($p->reference ? ' · ' . $p->reference : ''),
                'amount_paise' => $p->amount_paise,
            ];
        }

        if (Schema::hasTable('payable_payments')) {
            foreach (PayablePayment::where('payee_type', Party::class)->where('payee_id', $party->id)
                ->where('kind', PayablePayment::KIND_REFUND)->get() as $r) {
                $entries[] = [
                    'date' => $r->paid_on->toDateString(), 'kind' => 'invoice', 'id' => $r->id,
                    'label' => 'Refund ' . strtoupper($r->method) . ($r->reference ? ' · ' . $r->reference : ''),
                    'amount_paise' => $r->amount_paise,
                ];
            }
        }

        return Ledger::statement($party->opening_balance_paise, $entries);
    }
}
