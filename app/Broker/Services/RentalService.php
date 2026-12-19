<?php

namespace App\Broker\Services;

use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Broker\Models\Rental;

class RentalService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    /** Monthly rent invoice for the tenant party. */
    public function generateInvoice(Rental $rental, string $issueDate): Invoice
    {
        $rental->loadMissing(['tenantParty', 'property']);

        return $this->invoices->create($rental->tenantParty, [
            'issue_date' => $issueDate,
            'due_date' => now()->setDay(min((int) $rental->due_day, now()->daysInMonth))->toDateString(),
            'lines' => [[
                'description' => __('broker.rent_for') . ' — ' . ($rental->property?->title ?? ''),
                'qty' => 1,
                'rate' => Money::rupees((int) $rental->monthly_rent_paise),
                'gst_rate' => (string) $rental->gst_rate,
            ]],
            'theme' => 'default',
        ]);
    }

    public function recordRentPayment(Rental $rental, string|int|float $rupees, string $method, string $paidOn): Invoice
    {
        $invoice = $this->generateInvoice($rental, $paidOn);
        $amount = Money::toPaise($rupees);
        if ($amount > 0 && $invoice->duePaise() > 0) {
            $this->payments->record($rental->tenantParty, min($amount, $invoice->duePaise()), [
                'method' => $method, 'paid_on' => $paidOn,
            ], $invoice->id);
        }
        $rental->update(['last_paid_on' => $paidOn]);

        return $invoice->fresh();
    }
}
