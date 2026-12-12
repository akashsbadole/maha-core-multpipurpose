<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\PaymentAllocator;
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
}
