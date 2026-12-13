<?php

namespace App\Events\Services;

use App\Models\Party;
use App\Services\PayableService;
use App\Support\Money;
use App\Events\Models\Booking;
use App\Events\Models\ChecklistItem;
use App\Events\Models\Package;
use App\Events\Models\Quote;
use App\Events\Models\QuoteLine;
use App\Events\Models\VendorPayment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EventsFeatureService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    /** Catering package → draft quote line priced per plate × guests. */
    public function quoteFromPackage(Booking $booking, Package $package, int $guests): Quote
    {
        if ($guests < 1) {
            throw new InvalidArgumentException(__('events.guests_positive'));
        }

        return DB::transaction(function () use ($booking, $package, $guests) {
            $quote = Quote::create(['booking_id' => $booking->id, 'status' => 'draft']);
            $quote->lines()->create([
                'description' => $package->name . ' (' . __('events.per_plate') . ')',
                'qty' => $guests,
                'rate_paise' => $package->price_paise,
                'gst_rate' => '0',
            ]);
            $booking->update(['quote_id' => $quote->id]);

            return $quote->refresh();
        });
    }

    /** Change plate count on a draft quote line (accepted quotes are locked by the invoice). */
    public function changePlates(QuoteLine $line, int $guests): QuoteLine
    {
        if ($guests < 1) {
            throw new InvalidArgumentException(__('events.guests_positive'));
        }
        $quote = $line->quote;
        if ($quote->status !== 'draft') {
            throw new InvalidArgumentException(__('events.quote_locked'));
        }
        $line->update(['qty' => $guests]);

        return $line->refresh();
    }

    public function recordVendorPayment(Booking $booking, Party $vendor, string $label, string|int|float $rupees, string $paidOn, string $method): VendorPayment
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('events.amount_positive'));
        }

        return DB::transaction(function () use ($booking, $vendor, $label, $amount, $paidOn, $method) {
            $payment = VendorPayment::create([
                'booking_id' => $booking->id,
                'vendor_party_id' => $vendor->id,
                'label' => trim($label),
                'amount_paise' => $amount,
                'paid_on' => $paidOn,
            ]);

            $payable = $this->payables->recordPayable($vendor, $amount, $paidOn, $payment);
            $payment->update(['payable_id' => $payable->id]);
            $this->payables->recordOutboundPayment($vendor, $amount, [
                'method' => $method, 'paid_on' => $paidOn,
            ], $payable->id);

            return $payment->refresh();
        });
    }

    public function addChecklistItem(Booking $booking, string $label): ChecklistItem
    {
        return ChecklistItem::create([
            'booking_id' => $booking->id, 'label' => trim($label), 'done' => false,
        ]);
    }

    public function toggleChecklistItem(ChecklistItem $item): ChecklistItem
    {
        $item->update([
            'done' => ! $item->done,
            'done_at' => $item->done ? null : now(),
        ]);

        return $item->refresh();
    }

    /** Seed a sensible day-of checklist for a confirmed booking. */
    public function seedDefaultChecklist(Booking $booking): void
    {
        foreach ([__('events.check_hall'), __('events.check_power'), __('events.check_catering'), __('events.check_decor'), __('events.check_cleanup')] as $label) {
            ChecklistItem::firstOrCreate(['booking_id' => $booking->id, 'label' => $label]);
        }
    }
}
