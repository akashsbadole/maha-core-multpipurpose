<?php

namespace App\Events\Services;

use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\Money;
use App\Events\Models\Booking;
use App\Events\Models\Schedule;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function add(Booking $booking, string $dueOn, string|int|float $rupees, ?string $label = null): Schedule
    {
        return Schedule::create([
            'booking_id' => $booking->id,
            'due_on' => $dueOn,
            'amount_paise' => Money::toPaise($rupees),
            'label' => $label,
        ]);
    }

    public function invoiceSchedule(Schedule $schedule, string $issueDate): Invoice
    {
        return DB::transaction(function () use ($schedule, $issueDate) {
            $locked = Schedule::whereKey($schedule->getKey())->lockForUpdate()->with(['booking.party'])->firstOrFail();
            if ($locked->invoice_id) {
                return $locked->invoice;
            }

            $invoice = $this->invoices->create($locked->booking->party, [
                'issue_date' => $issueDate,
                'due_date' => $locked->due_on->toDateString(),
                'notes' => $locked->label,
                'lines' => [[
                    'description' => $locked->label ?: __('events.instalment'),
                    'qty' => 1,
                    'rate' => Money::rupees((int) $locked->amount_paise),
                    'gst_rate' => '0',
                ]],
            ]);
            $locked->update(['invoice_id' => $invoice->id]);

            return $invoice;
        });
    }
}
