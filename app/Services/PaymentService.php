<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\PaymentAllocator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Record money received from a party and allocate it to open invoices:
     * the preferred invoice first (if given), then oldest first. Any excess
     * stays on the payment as an advance (it still reduces the party balance).
     *
     * @param  array{method:string, paid_on:string, reference?:?string, notes?:?string}  $meta
     */
    public function record(Party $party, int $amountPaise, array $meta, ?int $preferInvoiceId = null): Payment
    {
        return DB::transaction(function () use ($party, $amountPaise, $meta, $preferInvoiceId) {
            $payment = Payment::create([
                'party_id' => $party->id,
                'amount_paise' => $amountPaise,
                'method' => $meta['method'],
                'paid_on' => $meta['paid_on'],
                'reference' => $meta['reference'] ?? null,
                'notes' => $meta['notes'] ?? null,
            ]);

            $open = Invoice::where('party_id', $party->id)
                ->open()
                ->orderBy('issue_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $due = [];
            foreach ($open as $id => $invoice) {
                $due[$id] = $invoice->duePaise();
            }

            if ($preferInvoiceId !== null && isset($due[$preferInvoiceId])) {
                $due = [$preferInvoiceId => $due[$preferInvoiceId]] + array_diff_key($due, [$preferInvoiceId => true]);
            }

            $result = PaymentAllocator::allocate($amountPaise, $due);

            foreach ($result['allocations'] as $invoiceId => $amount) {
                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoiceId,
                    'amount_paise' => $amount,
                ]);

                $invoice = $open[$invoiceId];
                $invoice->paid_paise += $amount;
                $invoice->status = $invoice->paid_paise >= $invoice->total_paise
                    ? Invoice::STATUS_PAID
                    : Invoice::STATUS_PARTIAL;
                $invoice->save();
            }

            return $payment;
        });
    }

    /**
     * Change a recorded payment: reverse its old allocations, update the
     * payment row, then allocate the new amount (preferred invoice first
     * if it is still open after reversal, otherwise oldest first).
     *
     * @param  array{method?:string, paid_on?:string, reference?:?string, notes?:?string}  $attributes
     */
    public function update(Payment $payment, int $amountPaise, array $attributes, ?int $preferredInvoiceId = null): Payment
    {
        return DB::transaction(function () use ($payment, $amountPaise, $attributes, $preferredInvoiceId) {
            $lockedPayment = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            $oldAllocations = PaymentAllocation::where('payment_id', $lockedPayment->id)->get();
            $oldInvoiceIds = $oldAllocations->pluck('invoice_id')->map(fn ($id) => (int) $id)->all();

            $invoices = $this->lockInvoicesForParty(
                (int) $lockedPayment->party_id,
                $oldInvoiceIds,
                $preferredInvoiceId !== null ? [$preferredInvoiceId] : []
            );

            $this->reverseAllocations($invoices, $oldAllocations);
            PaymentAllocation::where('payment_id', $lockedPayment->id)->delete();

            foreach (['method', 'paid_on', 'reference', 'notes'] as $key) {
                if (array_key_exists($key, $attributes)) {
                    $lockedPayment->{$key} = $attributes[$key];
                }
            }
            $lockedPayment->amount_paise = $amountPaise;
            $lockedPayment->save();

            $due = [];
            foreach ($invoices as $invoice) {
                if ($invoice->status === Invoice::STATUS_VOID) {
                    continue;
                }
                $due[(int) $invoice->id] = $invoice->duePaise();
            }

            if ($preferredInvoiceId !== null && isset($due[$preferredInvoiceId])) {
                $due = [$preferredInvoiceId => $due[$preferredInvoiceId]] + array_diff_key($due, [$preferredInvoiceId => true]);
            }

            $result = PaymentAllocator::allocate($amountPaise, $due);

            foreach ($result['allocations'] as $invoiceId => $amount) {
                PaymentAllocation::create([
                    'payment_id' => $lockedPayment->id,
                    'invoice_id' => $invoiceId,
                    'amount_paise' => $amount,
                ]);

                $invoice = $invoices->firstWhere('id', $invoiceId);
                $invoice->paid_paise += $amount;
                $invoice->status = $this->statusFor($invoice);
                $invoice->save();
            }

            return $lockedPayment;
        });
    }

    /** Delete a payment only after reversing every allocation it made. */
    public function reverse(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $lockedPayment = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            $oldAllocations = PaymentAllocation::where('payment_id', $lockedPayment->id)->get();
            $oldInvoiceIds = $oldAllocations->pluck('invoice_id')->map(fn ($id) => (int) $id)->all();

            $invoices = $this->lockInvoicesForParty((int) $lockedPayment->party_id, $oldInvoiceIds, []);

            $this->reverseAllocations($invoices, $oldAllocations);
            PaymentAllocation::where('payment_id', $lockedPayment->id)->delete();

            $lockedPayment->delete();
        });
    }

    /**
     * Lock the invoices a (re)allocation may touch, oldest first: every open
     * invoice of the party, plus the ones this payment was allocated to and
     * any preferred invoice.
     *
     * @param  array<int,int>  $extraInvoiceIds
     * @param  array<int,int>  $preferredInvoiceIds
     */
    private function lockInvoicesForParty(int $partyId, array $extraInvoiceIds, array $preferredInvoiceIds): EloquentCollection
    {
        return Invoice::where('party_id', $partyId)
            ->where(function ($q) use ($extraInvoiceIds, $preferredInvoiceIds) {
                $q->whereIn('invoices.status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]);

                if ($extraInvoiceIds !== []) {
                    $q->orWhereIn('invoices.id', $extraInvoiceIds);
                }

                if ($preferredInvoiceIds !== []) {
                    $q->orWhereIn('invoices.id', $preferredInvoiceIds);
                }
            })
            ->orderBy('issue_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /** @param  \Illuminate\Support\Collection<int, PaymentAllocation>  $allocations */
    private function reverseAllocations(EloquentCollection $invoices, $allocations): void
    {
        foreach ($allocations as $allocation) {
            $invoice = $invoices->firstWhere('id', $allocation->invoice_id);

            if ($invoice === null) {
                continue;
            }

            $invoice->paid_paise = max(0, (int) $invoice->paid_paise - (int) $allocation->amount_paise);
            $invoice->status = $this->statusFor($invoice);
            $invoice->save();
        }
    }

    private function statusFor(Invoice $invoice): string
    {
        if ($invoice->status === Invoice::STATUS_VOID) {
            return Invoice::STATUS_VOID;
        }

        if ($invoice->paid_paise <= 0) {
            return Invoice::STATUS_UNPAID;
        }

        return $invoice->paid_paise >= $invoice->total_paise
            ? Invoice::STATUS_PAID
            : Invoice::STATUS_PARTIAL;
    }
}
