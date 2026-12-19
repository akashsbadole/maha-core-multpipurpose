<?php

namespace App\Retail\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\WalkInCustomer;
use App\Support\InvoiceCalculator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    /**
     * One counter bill: whatever is received now is recorded as a payment against this bill;
     * the rest stays as udhari on the customer's ledger.
     *
     * @param  array<int, array{description:string, qty:mixed, rate:mixed, gst_rate:mixed}>  $lines
     *
     * @throws BillingRule
     */
    public function create(?Party $party, array $lines, bool $pricesIncludeGst, int $receivedPaise, string $method, ?string $dueDate): Invoice
    {
        if (! in_array($method, ['cash', 'upi'], true)) {
            throw new InvalidArgumentException('Unknown payment method.');
        }

        $total = InvoiceCalculator::calculate($lines, $pricesIncludeGst)['total_paise'];

        if ($receivedPaise < 0 || $receivedPaise > $total) {
            throw new BillingRule('received_exceeds_total');
        }
        if ($party === null && $receivedPaise < $total) {
            throw new BillingRule('walk_in_full_payment');
        }

        return DB::transaction(function () use ($party, $lines, $pricesIncludeGst, $receivedPaise, $method, $dueDate, $total) {
            $party ??= WalkInCustomer::get();
            $today = today()->toDateString();

            $invoice = $this->invoices->create($party, [
                'issue_date' => $today,
                'due_date' => $receivedPaise >= $total ? null : $dueDate,
                'lines' => $lines,
                'tax_inclusive' => $pricesIncludeGst,
                'theme' => 'default',
            ]);

            if ($receivedPaise > 0) {
                $due = $invoice->fresh()->duePaise();
                $record = min($receivedPaise, $due);
                if ($record > 0) {
                    $this->payments->record($party, $record, ['method' => $method, 'paid_on' => $today], $invoice->id);
                }
            }

            return $invoice->fresh();
        });
    }
}
