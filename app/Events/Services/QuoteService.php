<?php

namespace App\Events\Services;

use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\Money;
use App\Events\Models\Booking;
use App\Events\Models\Quote;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QuoteService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    /** @param array<int,array{description:string, qty:mixed, rate:mixed, gst_rate:string}> $lines rupee rates */
    public function create(Booking $booking, array $lines): Quote
    {
        $lines = array_values(array_filter($lines, fn ($l) => trim((string) ($l['description'] ?? '')) !== ''));
        if ($lines === []) {
            throw new InvalidArgumentException(__('events.lines_required'));
        }

        return DB::transaction(function () use ($booking, $lines) {
            $quote = Quote::create(['booking_id' => $booking->id, 'status' => 'draft']);
            foreach ($lines as $line) {
                $quote->lines()->create([
                    'description' => trim($line['description']),
                    'qty' => $line['qty'],
                    'rate_paise' => Money::toPaise($line['rate']),
                    'gst_rate' => $line['gst_rate'],
                ]);
            }
            $booking->update(['quote_id' => $quote->id]);

            return $quote->refresh();
        });
    }

    public function accept(Quote $quote, string $issueDate): Invoice
    {
        return DB::transaction(function () use ($quote, $issueDate) {
            $locked = Quote::whereKey($quote->getKey())->lockForUpdate()->with(['booking.party', 'lines'])->firstOrFail();

            // Retry/second accept: the booking already has its invoice — return it
            // instead of throwing or creating a duplicate.
            if ($locked->booking->invoice_id !== null) {
                $existing = Invoice::whereKey($locked->booking->invoice_id)->first();
                if ($existing !== null) {
                    if ($locked->status !== 'accepted') {
                        $locked->update(['status' => 'accepted']);
                    }

                    return $existing;
                }
            }

            if ($locked->status === 'accepted') {
                throw new InvalidArgumentException(__('events.quote_already_accepted'));
            }

            $lines = $locked->lines->map(fn ($l) => [
                'description' => $l->description,
                'qty' => (float) $l->qty,
                'rate' => Money::rupees((int) $l->rate_paise),
                'gst_rate' => $l->gst_rate,
            ])->all();

            $invoice = $this->invoices->create($locked->booking->party, [
                'issue_date' => $issueDate,
                'lines' => $lines,
            ]);

            $locked->update(['status' => 'accepted']);
            $locked->booking->update(['invoice_id' => $invoice->id, 'quote_id' => $locked->id]);

            return $invoice;
        });
    }
}
