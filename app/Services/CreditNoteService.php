<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\CreditNoteSequence;
use App\Models\Invoice;
use App\Support\FinancialYear;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Credit notes: a numbered document that reduces what an invoice owes.
 * Money effect goes through InvoiceService::applyAdjustment (reason
 * 'correction') so ledger balances stay truthful; the credit note itself
 * is the customer-facing record with its own CN/FY/NNNN sequence.
 */
class CreditNoteService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function issue(Invoice $invoice, string|int|float $rupees, string $issueDate, ?string $reason = null): CreditNote
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('messages.credit_note_amount_positive'));
        }

        return DB::transaction(function () use ($invoice, $amount, $issueDate, $reason) {
            $locked = Invoice::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === Invoice::STATUS_VOID) {
                throw new InvalidArgumentException(__('messages.credit_note_void_invoice'));
            }
            if ($amount > $locked->duePaise()) {
                throw new InvalidArgumentException(__('messages.credit_note_exceeds_due'));
            }

            $date = Carbon::parse($issueDate);
            $fy = FinancialYear::label($date);
            $seq = CreditNoteSequence::firstOrCreate(['fy' => $fy], ['last' => 0]);
            $seq = CreditNoteSequence::whereKey($seq->id)->lockForUpdate()->first();
            $seq->increment('last');
            $number = sprintf('CN/%s/%04d', $fy, $seq->last);

            $note = CreditNote::create([
                'invoice_id' => $locked->id,
                'number' => $number,
                'issue_date' => $date->toDateString(),
                'amount_paise' => $amount,
                'reason' => $reason,
            ]);

            $this->invoices->applyAdjustment($locked, -$amount, 'correction', $number);

            return $note;
        });
    }
}
