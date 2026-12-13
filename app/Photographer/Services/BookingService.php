<?php

namespace App\Photographer\Services;

use App\Models\Party;
use App\Models\Payment;
use App\Photographer\Models\Booking;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly LedgerService $ledger,
    ) {
    }

    /**
     * @param  array{package_id?:?int, event_kind?:string, event_on:string, time_from?:?string,
     *               time_to?:?string, venue?:?string, gallery_url?:?string, approval_status?:?string,
     *               revision_notes?:?string, stage?:string}  $data
     */
    public function create(Party $party, array $data): Booking
    {
        return DB::transaction(function () use ($party, $data) {
            $booking = Booking::create([
                'party_id' => $party->id,
                'package_id' => $data['package_id'] ?? null,
                'event_kind' => $data['event_kind'] ?? 'other',
                'event_on' => $data['event_on'],
                'time_from' => $data['time_from'] ?? null,
                'time_to' => $data['time_to'] ?? null,
                'venue' => $data['venue'] ?? null,
                'stage' => $data['stage'] ?? 'enquiry',
                'gallery_url' => $data['gallery_url'] ?? null,
                'approval_status' => $data['approval_status'] ?? null,
                'revision_notes' => $data['revision_notes'] ?? null,
            ]);

            app(DeliverableService::class)->ensureForBooking($booking);

            return $booking;
        });
    }

    /**
     * @param  array<string,mixed>  $data
     */
    public function update(Booking $booking, array $data): Booking
    {
        $allowed = [
            'party_id', 'package_id', 'event_kind', 'event_on', 'time_from', 'time_to',
            'venue', 'gallery_url', 'approval_status', 'revision_notes',
        ];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $data)) {
                $booking->{$key} = $data[$key] ?: ($key === 'party_id' ? $booking->party_id : null);
            }
        }
        $booking->save();

        return $booking->refresh();
    }

    /**
     * Record an advance received from the booking party (rupees, e.g. "5,000").
     * Goes through PaymentService: allocated to the booking invoice first when
     * one exists, otherwise it stays as the party's unallocated advance until
     * an invoice is created (InvoiceService auto-applies advance on create).
     */
    public function recordAdvance(Booking $booking, string|int|float $rupees, string $method, string $date): Payment
    {
        $paise = Money::toPaise($rupees);
        if ($paise <= 0) {
            throw new InvalidArgumentException('Advance amount must be greater than zero.');
        }

        return $this->payments->record(
            $booking->party,
            $paise,
            ['method' => $method, 'paid_on' => $date],
            $booking->invoice_id ? (int) $booking->invoice_id : null,
        );
    }

    /** True when the party has unallocated advance, or the booking invoice has been paid towards. */
    public function hasAdvance(Booking $booking): bool
    {
        if ($this->ledger->advance($booking->party) > 0) {
            return true;
        }

        return $booking->invoice !== null && (int) $booking->invoice->paid_paise > 0;
    }

    /** A confirmed booking needs money in hand: an advance, or a payment against its invoice. */
    public function confirm(Booking $booking): Booking
    {
        if (in_array($booking->stage, ['delivered', 'cancelled'], true)) {
            throw new InvalidArgumentException('Only an enquiry booking can be confirmed.');
        }

        if (! $this->hasAdvance($booking)) {
            throw new InvalidArgumentException('Record an advance before confirming this booking.');
        }

        $booking->update(['stage' => 'confirmed']);

        return $booking->refresh();
    }

    public function deliver(Booking $booking): Booking
    {
        $booking->update(['stage' => 'delivered']);
        app(DeliverableService::class)->advance($booking, 'delivered');

        return $booking->refresh();
    }

    public function cancel(Booking $booking): Booking
    {
        $booking->update(['stage' => 'cancelled']);

        return $booking->refresh();
    }
}
