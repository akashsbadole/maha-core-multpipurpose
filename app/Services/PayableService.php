<?php

namespace App\Services;

use App\Models\Payable;
use App\Models\PayableAllocation;
use App\Models\PayablePayment;
use App\Support\PaymentAllocator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Money-out ledger: the mirror image of PaymentService for payables.
 * Payee is a Party (farmer, company, vendor) or a module person
 * (worker, driver, teacher, stylist, crew). Excess outbound stays as
 * advance-to-payee and auto-applies to the next payable.
 */
class PayableService
{
    /** @return array{type:string, id:int} */
    public static function payeeKey(Model $payee): array
    {
        return ['type' => $payee->getMorphClass(), 'id' => (int) $payee->getKey()];
    }

    public function recordPayable(Model $payee, int $amountPaise, ?string $dueOn = null, ?Model $source = null, ?string $notes = null): Payable
    {
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Payable amount must be positive.');
        }

        return DB::transaction(function () use ($payee, $amountPaise, $dueOn, $source, $notes) {
            $key = self::payeeKey($payee);

            $payable = Payable::create([
                'payee_type' => $key['type'], 'payee_id' => $key['id'],
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source ? (int) $source->getKey() : null,
                'amount_paise' => $amountPaise, 'paid_paise' => 0,
                'due_on' => $dueOn, 'notes' => $notes,
            ]);

            $this->applyAdvanceTo($key['type'], $key['id'], $payable);

            return $payable->refresh();
        });
    }

    /**
     * @param  array{method:string, paid_on:string, reference?:?string, notes?:?string}  $meta
     */
    public function recordOutboundPayment(Model $payee, int $amountPaise, array $meta, ?int $preferPayableId = null, string $kind = PayablePayment::KIND_PAYABLE): PayablePayment
    {
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Payment amount must be positive.');
        }

        return DB::transaction(function () use ($payee, $amountPaise, $meta, $preferPayableId, $kind) {
            $key = self::payeeKey($payee);

            $payment = PayablePayment::create([
                'payee_type' => $key['type'], 'payee_id' => $key['id'],
                'kind' => $kind, 'amount_paise' => $amountPaise,
                'method' => $meta['method'], 'paid_on' => $meta['paid_on'],
                'reference' => $meta['reference'] ?? null,
                'notes' => $meta['notes'] ?? null,
            ]);

            if ($kind === PayablePayment::KIND_PAYABLE) {
                $open = Payable::forPayee($key['type'], $key['id'])->open()
                    ->orderBy('due_on')->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                $due = [];
                foreach ($open as $id => $p) {
                    $due[$id] = $p->duePaise();
                }
                if ($preferPayableId !== null && isset($due[$preferPayableId])) {
                    $due = [$preferPayableId => $due[$preferPayableId]] + array_diff_key($due, [$preferPayableId => true]);
                }

                $result = PaymentAllocator::allocate($amountPaise, $due);
                foreach ($result['allocations'] as $payableId => $amount) {
                    PayableAllocation::create([
                        'payable_payment_id' => $payment->id,
                        'payable_id' => $payableId, 'amount_paise' => $amount,
                    ]);
                    $open[$payableId]->paid_paise += $amount;
                    $open[$payableId]->save();
                }
            }

            return $payment;
        });
    }

    /** Delete an outbound payment, reversing its allocations. */
    public function reverseOutboundPayment(PayablePayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $locked = PayablePayment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            $allocations = PayableAllocation::where('payable_payment_id', $locked->id)->lockForUpdate()->get();

            foreach ($allocations as $allocation) {
                $payable = Payable::whereKey($allocation->payable_id)->lockForUpdate()->first();
                if ($payable) {
                    $payable->paid_paise = max(0, $payable->paid_paise - $allocation->amount_paise);
                    $payable->save();
                }
            }
            PayableAllocation::where('payable_payment_id', $locked->id)->delete();
            $locked->delete();
        });
    }

    /** Money paid to this payee but not yet matched to a payable. */
    public function advance(Model $payee): int
    {
        $key = self::payeeKey($payee);
        $paid = (int) PayablePayment::where('payee_type', $key['type'])->where('payee_id', $key['id'])
            ->where('kind', PayablePayment::KIND_PAYABLE)->sum('amount_paise');
        $allocated = (int) PayableAllocation::whereHas('payablePayment', fn ($q) => $q
            ->where('payee_type', $key['type'])->where('payee_id', $key['id']))->sum('amount_paise');

        return max(0, $paid - $allocated);
    }

    /** Total still owed to this payee across open payables. */
    public function balanceOwed(Model $payee): int
    {
        $key = self::payeeKey($payee);

        return (int) Payable::forPayee($key['type'], $key['id'])->open()
            ->selectRaw('COALESCE(sum(amount_paise - paid_paise), 0) as owed')->value('owed');
    }

    private function applyAdvanceTo(string $type, int $id, Payable $payable): void
    {
        $remaining = $payable->duePaise();
        if ($remaining <= 0) {
            return;
        }

        $payments = PayablePayment::where('payee_type', $type)->where('payee_id', $id)
            ->where('kind', PayablePayment::KIND_PAYABLE)
            ->orderBy('paid_on')->orderBy('id')->lockForUpdate()->get();

        foreach ($payments as $payment) {
            if ($remaining <= 0) {
                break;
            }
            $unallocated = $payment->unallocatedPaise();
            if ($unallocated <= 0) {
                continue;
            }
            $take = min($unallocated, $remaining);
            PayableAllocation::create([
                'payable_payment_id' => $payment->id,
                'payable_id' => $payable->id, 'amount_paise' => $take,
            ]);
            $payable->paid_paise += $take;
            $remaining -= $take;
        }

        if ($payable->isDirty('paid_paise')) {
            $payable->save();
        }
    }
}
