<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceSequence;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\FinancialYear;
use App\Support\InvoiceCalculator;
use App\Support\PaymentAllocator;
use App\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(private readonly TenantContext $tenants)
    {
    }

    /**
     * @param  array{issue_date:string, due_date?:?string, notes?:?string, lines:array, tax_inclusive?:bool}  $data
     */
    public function create(Party $party, array $data): Invoice
    {
        $tenant = $this->tenants->get() ?? throw new InvalidArgumentException('No active tenant.');
        $calc = InvoiceCalculator::calculate($data['lines'], (bool) ($data['tax_inclusive'] ?? false));

        return DB::transaction(function () use ($party, $data, $tenant, $calc) {
            $issued = \Illuminate\Support\Carbon::parse($data['issue_date']);

            $invoice = Invoice::create([
                'party_id' => $party->id,
                'number' => $this->nextNumber(filled($tenant->invoice_prefix) ? $tenant->invoice_prefix : 'INV', $issued),
                'issue_date' => $issued->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'subtotal_paise' => $calc['subtotal_paise'],
                'tax_paise' => $calc['tax_paise'],
                'total_paise' => $calc['total_paise'],
                'paid_paise' => 0,
                'status' => Invoice::STATUS_UNPAID,
                'notes' => $data['notes'] ?? null,
                'tax_inclusive' => (bool) ($data['tax_inclusive'] ?? false),
            ]);

            $invoice->items()->createMany($calc['lines']);

            $this->applyAdvance($party, $invoice);

            return $invoice;
        });
    }

    /**
     * Match any unallocated advance the party already paid against this new
     * invoice (FIFO by paid_on, id). Explicit payments recorded later for
     * this invoice (Retail/Pharmacy/Clinic services) are capped at the
     * remaining due by PaymentService, so excess simply becomes advance again.
     */
    private function applyAdvance(Party $party, Invoice $invoice): void
    {
        if ($invoice->total_paise <= 0) {
            return;
        }

        $received = (int) Payment::where('party_id', $party->id)->sum('amount_paise');
        $allocated = (int) PaymentAllocation::whereHas('payment', fn ($q) => $q->where('party_id', $party->id))->sum('amount_paise');

        if ($received - $allocated <= 0) {
            return;
        }

        $payments = Payment::where('party_id', $party->id)
            ->orderBy('paid_on')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $remainingDue = $invoice->duePaise();
        $applied = 0;

        foreach ($payments as $payment) {
            if ($remainingDue <= 0) {
                break;
            }

            $alreadyAllocated = (int) PaymentAllocation::where('payment_id', $payment->id)->sum('amount_paise');
            $unallocated = (int) $payment->amount_paise - $alreadyAllocated;

            if ($unallocated <= 0) {
                continue;
            }

            $take = min($unallocated, $remainingDue);
            $result = PaymentAllocator::allocate($take, [$invoice->id => $remainingDue]);

            foreach ($result['allocations'] as $invoiceId => $amount) {
                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoiceId,
                    'amount_paise' => $amount,
                ]);

                $applied += $amount;
                $remainingDue -= $amount;
            }
        }

        if ($applied > 0) {
            $invoice->paid_paise += $applied;
            $invoice->status = $invoice->paid_paise >= $invoice->total_paise
                ? Invoice::STATUS_PAID
                : Invoice::STATUS_PARTIAL;
            $invoice->save();
        }
    }

    /**
     * Edit an invoice in one transaction. The invoice number never changes.
     * Unpaid invoices may be edited in full; once money is received against
     * an invoice only due_date and notes may change.
     *
     * @param  array{party_id?:int, issue_date?:string, due_date?:?string, notes?:?string, lines?:array, tax_inclusive?:bool}  $data
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            $locked = Invoice::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === Invoice::STATUS_VOID) {
                throw new InvalidArgumentException('Voided invoices cannot be edited.');
            }

            if (array_key_exists('due_date', $data)) {
                $locked->due_date = $data['due_date'] ?: null;
            }

            if (array_key_exists('notes', $data)) {
                $locked->notes = $data['notes'];
            }

            if ($locked->paid_paise > 0) {
                $locked->save();

                return $locked;
            }

            if (! empty($data['party_id'])) {
                if (Party::whereKey($data['party_id'])->lockForUpdate()->first() === null) {
                    throw new InvalidArgumentException('Customer not found for this business.');
                }

                $locked->party_id = (int) $data['party_id'];
            }

            if (! empty($data['issue_date'])) {
                $locked->issue_date = \Illuminate\Support\Carbon::parse($data['issue_date'])->toDateString();
            }

            $taxInclusive = array_key_exists('tax_inclusive', $data)
                ? (bool) $data['tax_inclusive']
                : (bool) $locked->tax_inclusive;

            if (! empty($data['lines'])) {
                $calc = InvoiceCalculator::calculate($data['lines'], $taxInclusive);

                $locked->subtotal_paise = $calc['subtotal_paise'];
                $locked->tax_paise = $calc['tax_paise'];
                $locked->total_paise = $calc['total_paise'];
                $locked->tax_inclusive = $taxInclusive;

                $locked->items()->delete();
                $locked->items()->createMany($calc['lines']);
            } elseif (array_key_exists('tax_inclusive', $data)) {
                $locked->tax_inclusive = $taxInclusive;
            }

            $locked->save();

            return $locked;
        });
    }

    /** Gap-free per-tenant, per-financial-year numbering: INV/2026-27/0001. */
    private function nextNumber(string $prefix, CarbonInterface $issued): string
    {
        $fy = FinancialYear::label($issued);

        $seq = InvoiceSequence::firstOrCreate(['fy' => $fy], ['last' => 0]);
        $seq = InvoiceSequence::whereKey($seq->getKey())->lockForUpdate()->firstOrFail();
        $seq->last = $seq->last + 1;
        $seq->save();

        return sprintf('%s/%s/%04d', $prefix, $fy, $seq->last);
    }

    /** Only unpaid invoices can be voided, so ledger and allocations never get out of sync. */
    public function void(Invoice $invoice): bool
    {
        return DB::transaction(function () use ($invoice) {
            $locked = Invoice::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === Invoice::STATUS_VOID || $locked->paid_paise > 0) {
                return false;
            }

            $locked->update(['status' => Invoice::STATUS_VOID, 'voided_at' => now()]);

            $this->restockPharmacy($locked);

            return true;
        });
    }

    /**
     * Put pharmacy stock back when a medicine sale invoice is voided.
     * Guarded by class/table existence so core-only installs never break.
     * Refills are only touched when refills actually link to sales/invoices.
     */
    private function restockPharmacy(Invoice $invoice): void
    {
        if (! class_exists(\App\Pharmacy\Models\SaleLine::class)
            || ! Schema::hasTable('sale_lines')
            || ! Schema::hasTable('batches')) {
            return;
        }

        $saleLines = \App\Pharmacy\Models\SaleLine::where('invoice_id', $invoice->id)
            ->orderBy('batch_id')
            ->orderBy('id')
            ->get();

        foreach ($saleLines as $line) {
            if (! class_exists(\App\Pharmacy\Models\Batch::class)) {
                return;
            }

            $batch = \App\Pharmacy\Models\Batch::whereKey($line->batch_id)->lockForUpdate()->first();

            if ($batch !== null) {
                $batch->qty_in_stock = (int) $batch->qty_in_stock + (int) $line->qty;
                $batch->save();
            }
        }

        if (class_exists(\App\Pharmacy\Models\Refill::class) && Schema::hasTable('refills')) {
            if (Schema::hasColumn('refills', 'invoice_id')) {
                \App\Pharmacy\Models\Refill::where('invoice_id', $invoice->id)
                    ->whereIn('status', ['pending', 'reminded'])
                    ->update(['status' => 'done']);
            } elseif (Schema::hasColumn('refills', 'sale_line_id') && $saleLines->isNotEmpty()) {
                \App\Pharmacy\Models\Refill::whereIn('sale_line_id', $saleLines->pluck('id'))
                    ->whereIn('status', ['pending', 'reminded'])
                    ->update(['status' => 'done']);
            }
        }
    }
}
