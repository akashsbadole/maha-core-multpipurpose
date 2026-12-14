<?php

namespace App\Photographer\Services;

use App\Models\Invoice;
use App\Photographer\Models\Booking;
use App\Photographer\Models\Quote;
use App\Services\InvoiceService;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QuoteService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    /**
     * @param  array<int, array{description?:string, qty?:mixed, rate?:mixed, rate_paise?:mixed, gst_rate?:mixed}>  $lines
     *        rate is in rupees; rate_paise takes precedence when given.
     */
    public function createDraft(Booking $booking, array $lines): Quote
    {
        $normalised = [];
        foreach ($lines as $line) {
            $ratePaise = isset($line['rate_paise']) && $line['rate_paise'] !== null && $line['rate_paise'] !== ''
                ? (int) $line['rate_paise']
                : Money::toPaise($line['rate'] ?? 0);

            $normalised[] = [
                'description' => trim((string) ($line['description'] ?? '')),
                'qty' => $line['qty'] ?? 1,
                'rate_paise' => $ratePaise,
                'gst_rate' => (string) ($line['gst_rate'] ?? '0'),
            ];
        }

        // Validates descriptions, quantities and GST slabs before anything is persisted.
        InvoiceCalculator::calculate(array_map(fn ($l) => [
            'description' => $l['description'],
            'qty' => $l['qty'],
            'rate' => Money::rupees($l['rate_paise']),
            'gst_rate' => $l['gst_rate'],
        ], $normalised));

        return DB::transaction(function () use ($booking, $normalised) {
            $quote = Quote::create(['booking_id' => $booking->id, 'status' => 'draft']);
            $quote->lines()->createMany($normalised);

            return $quote->refresh()->load('lines');
        });
    }

    public function send(Quote $quote): Quote
    {
        if ($quote->status === 'accepted') {
            throw new InvalidArgumentException('An accepted quote cannot be sent again.');
        }
        $quote->update(['status' => 'sent']);

        return $quote->refresh();
    }

    public function total(Quote $quote): int
    {
        return $quote->totalPaise();
    }

    /**
     * Accepting a quote turns it into the booking invoice (existing unallocated
     * party advance auto-applies inside InvoiceService) and links the booking.
     */
    public function accept(Quote $quote, ?string $issueDate = null): Invoice
    {
        return DB::transaction(function () use ($quote, $issueDate) {
            $locked = Quote::whereKey($quote->getKey())->lockForUpdate()
                ->with(['lines', 'booking.party', 'booking.invoice'])
                ->firstOrFail();

            $booking = Booking::whereKey($locked->booking_id)->lockForUpdate()->firstOrFail();
            $booking->load('invoice');

            // Booking already invoiced (this quote, or an earlier accepted one):
            // return the existing invoice; never create a second one.
            if ($booking->invoice !== null) {
                if ($locked->status !== 'accepted') {
                    $locked->update(['status' => 'accepted']);
                }

                return $booking->invoice;
            }

            if ($locked->lines->isEmpty()) {
                throw new InvalidArgumentException('A quote without lines cannot be accepted.');
            }

            $invoice = $this->invoices->create($locked->booking->party, [
                'issue_date' => $issueDate ?? today()->toDateString(),
                'lines' => $locked->lines->map(fn ($l) => [
                    'description' => $l->description,
                    'qty' => (float) $l->qty,
                    'rate' => Money::rupees((int) $l->rate_paise),
                    'gst_rate' => (string) $l->gst_rate,
                ])->all(),
            ]);

            $locked->update(['status' => 'accepted']);
            $booking->update(['invoice_id' => $invoice->id]);

            return $invoice;
        });
    }
}
