<?php

namespace App\Events\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PayablePayment;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\PayableService;
use App\Support\Money;
use App\Events\Models\Booking;
use App\Events\Models\Quote;
use App\Events\Models\Resource;
use App\Events\Support\SlotOverlap;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PayableService $payables,
        private readonly InvoiceService $invoices,
    ) {
    }

    public function create(array $data): Booking
    {
        $stage = $data['stage'] ?? 'enquiry';

        return DB::transaction(function () use ($data, $stage) {
            $resource = Resource::whereKey($data['resource_id'])->lockForUpdate()->firstOrFail();

            if (in_array($stage, Booking::BLOCKING_STAGES, true)) {
                $this->assertNoOverlap($resource, $data, null);
            }

            return Booking::create([
                'party_id' => $data['party_id'],
                'resource_id' => $data['resource_id'],
                'title' => trim($data['title']),
                'event_kind' => $data['event_kind'] ?? null,
                'date_from' => $data['date_from'],
                'date_to' => $data['date_to'] ?? $data['date_from'],
                'slot' => $data['slot'] ?? 'full_day',
                'stage' => $stage,
                'hold_expires_on' => $data['hold_expires_on'] ?? null,
                'deposit_paise' => Money::toPaise($data['deposit'] ?? 0),
                'deposit_received_paise' => 0,
                'retained_pct' => $data['retained_pct'] ?? 0,
            ]);
        });
    }

    public function assertNoOverlap(Resource $resource, array $data, ?Booking $ignore): void
    {
        $others = Booking::where('resource_id', $resource->id)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
            ->blocking()
            ->get();

        foreach ($others as $other) {
            if (SlotOverlap::overlaps(
                $data['date_from'], $data['date_to'] ?? $data['date_from'], $data['slot'] ?? 'full_day',
                $other->date_from, $other->date_to, $other->slot,
            )) {
                throw new InvalidArgumentException(__('events.overlap_error', ['title' => $other->title]));
            }
        }
    }

    public function setStage(Booking $booking, string $stage, ?string $holdExpiresOn = null): Booking
    {
        return DB::transaction(function () use ($booking, $stage, $holdExpiresOn) {
            $locked = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($stage === 'tentative' && ! filled($holdExpiresOn ?? $locked->hold_expires_on)) {
                throw new InvalidArgumentException(__('events.hold_required'));
            }

            if ($stage === 'confirmed') {
                Resource::whereKey($locked->resource_id)->lockForUpdate()->firstOrFail();
                $this->assertNoOverlap($locked->resource, $locked->toArray(), $locked);
                if (! $this->hasAdvance($locked)) {
                    throw new InvalidArgumentException(__('events.advance_required'));
                }
            }

            if ($stage === 'tentative') {
                Resource::whereKey($locked->resource_id)->lockForUpdate()->firstOrFail();
                $this->assertNoOverlap($locked->resource, $locked->toArray(), $locked);
            }

            $locked->stage = $stage;
            if ($stage === 'tentative' && $holdExpiresOn) {
                $locked->hold_expires_on = $holdExpiresOn;
            }
            $locked->save();

            return $locked->refresh();
        });
    }

    public function recordDeposit(Booking $booking, string|int|float $rupees, string $method, string $date): Payment
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('events.amount_positive'));
        }

        return DB::transaction(function () use ($booking, $amount, $method, $date) {
            $locked = Booking::whereKey($booking->getKey())->lockForUpdate()->with('party')->firstOrFail();
            $payment = $this->payments->record($locked->party, $amount, [
                'method' => $method, 'paid_on' => $date,
                'reference' => 'booking:' . $locked->id . ':deposit',
            ], $locked->invoice_id);

            $locked->deposit_received_paise += $amount;
            $locked->save();

            return $payment;
        });
    }

    public function hasAdvance(Booking $booking): bool
    {
        if ((int) $booking->deposit_received_paise > 0) {
            return true;
        }
        if ($booking->invoice && (int) $booking->invoice->paid_paise > 0) {
            return true;
        }

        return $booking->schedules()->whereHas('invoice', fn ($q) => $q->where('paid_paise', '>', 0))->exists();
    }

    /** Cash held for this booking: allocations to its invoices + unallocated deposit payments. */
    public function cashHeldPaise(Booking $booking): int
    {
        $invoiceIds = collect([$booking->invoice_id])
            ->merge($booking->schedules()->pluck('invoice_id'))
            ->filter()->all();

        $allocated = $invoiceIds === [] ? 0 : (int) PaymentAllocation::whereIn('invoice_id', $invoiceIds)->sum('amount_paise');
        $depositPaid = (int) Payment::where('party_id', $booking->party_id)
            ->where('reference', 'booking:' . $booking->id . ':deposit')->sum('amount_paise');
        $depositAllocated = $invoiceIds === [] ? 0 : (int) PaymentAllocation::whereIn('invoice_id', $invoiceIds)
            ->whereHas('payment', fn ($q) => $q->where('reference', 'booking:' . $booking->id . ':deposit'))
            ->sum('amount_paise');

        return $allocated + max(0, $depositPaid - $depositAllocated);
    }

    /**
     * Cancel: retained_pct of the quote total is kept. The main invoice is
     * adjusted down to the retained amount (cancellation adjustments may go
     * below paid; the excess is refunded outbound), unpaid schedule invoices
     * are voided, paid schedule invoices are adjusted to zero, and any cash
     * held above the retained amount is refunded.
     */
    public function cancel(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $locked = Booking::whereKey($booking->getKey())->lockForUpdate()->with(['party', 'quote', 'invoice'])->firstOrFail();

            if ($locked->stage === 'cancelled') {
                return $locked;
            }

            $quoteTotal = $locked->quote?->totalPaise()
                ?? $locked->invoice?->total_paise
                ?? 0;
            $retained = (int) round($quoteTotal * (float) $locked->retained_pct / 100);

            $cashHeld = $this->cashHeldPaise($locked);

            if ($locked->invoice) {
                if ($locked->invoice->status === Invoice::STATUS_UNPAID && $retained === 0) {
                    $this->invoices->void($locked->invoice);
                } else {
                    $delta = $retained - (int) $locked->invoice->total_paise;
                    if ($delta !== 0) {
                        $this->invoices->applyAdjustment($locked->invoice, $delta, 'cancellation');
                    }
                }
            }

            foreach ($locked->schedules()->with('invoice')->get() as $schedule) {
                if (! $schedule->invoice) {
                    continue;
                }
                if ((int) $schedule->invoice->paid_paise === 0) {
                    $this->invoices->void($schedule->invoice);
                } else {
                    $delta = -(int) $schedule->invoice->total_paise;
                    if ($delta !== 0) {
                        $this->invoices->applyAdjustment($schedule->invoice, $delta, 'cancellation');
                    }
                }
            }

            $refund = max(0, $cashHeld - $retained);
            if ($refund > 0) {
                $this->payables->recordOutboundPayment($locked->party, $refund, [
                    'method' => 'cash', 'paid_on' => today()->toDateString(),
                    'notes' => __('events.cancellation_refund'),
                ], null, PayablePayment::KIND_REFUND);
            }

            $locked->stage = 'cancelled';
            $locked->save();

            return $locked->refresh();
        });
    }
}
