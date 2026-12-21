<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\InvoiceItem;
use App\Models\InvoiceSequence;
use App\Models\Party;
use App\Models\PayablePayment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Tenant;
use App\Pharmacy\Models\Batch;
use App\Pharmacy\Models\Refill;
use App\Pharmacy\Models\SaleLine;
use App\Support\FinancialYear;
use App\Support\Gstin;
use App\Support\IndianStates;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Support\PaymentAllocator;
use App\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(private readonly TenantContext $tenants) {}

    /**
     * Optional signed `adjustment_paise` (discount/loyalty/scholarship at
     * creation) is applied inside this transaction, before any party advance
     * is matched, so a discount is never lost because the advance already
     * settled the gross total. The resulting total must stay >= 0.
     *
     * @param  array{issue_date:string, due_date?:?string, notes?:?string, lines:array, tax_inclusive?:bool, place_of_supply_code?:?string, reverse_charge?:bool, adjustment_paise?:int, adjustment_reason?:?string, adjustment_notes?:?string}  $data
     */
    public function create(Party $party, array $data): Invoice
    {
        $tenant = $this->tenants->get() ?? throw new InvalidArgumentException('No active tenant.');
        if ((int) $party->tenant_id !== (int) $tenant->id) {
            throw new InvalidArgumentException('Customer not found for this business.');
        }
        $taxContext = $this->taxContext($tenant, $party, $data['place_of_supply_code'] ?? null);
        $this->ensureHsnSac($data['lines'], $tenant);
        $calc = InvoiceCalculator::calculate(
            $data['lines'],
            (bool) ($data['tax_inclusive'] ?? false),
            $taxContext['supply_type']
        );

        $adjustmentPaise = (int) ($data['adjustment_paise'] ?? 0);
        $adjustmentReason = $data['adjustment_reason'] ?? null;
        if ($adjustmentPaise !== 0) {
            if (! in_array($adjustmentReason, InvoiceAdjustment::REASONS, true)) {
                throw new InvalidArgumentException('Unknown adjustment reason.');
            }
            if ($calc['total_paise'] + $adjustmentPaise < 0) {
                throw new InvalidArgumentException('Adjustment would reduce the total below zero.');
            }
        }

        return DB::transaction(function () use ($party, $data, $tenant, $calc, $adjustmentPaise, $adjustmentReason, $taxContext) {
            $issued = Carbon::parse($data['issue_date']);

            $invoice = Invoice::create([
                'party_id' => $party->id,
                'number' => $this->nextNumber(filled($tenant->invoice_prefix) ? $tenant->invoice_prefix : 'INV', $issued),
                'issue_date' => $issued->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'subtotal_paise' => $calc['subtotal_paise'],
                'tax_paise' => $calc['tax_paise'],
                'cgst_paise' => $calc['cgst_paise'],
                'sgst_paise' => $calc['sgst_paise'],
                'igst_paise' => $calc['igst_paise'],
                'total_paise' => $calc['total_paise'] + $adjustmentPaise,
                'paid_paise' => 0,
                'status' => Invoice::STATUS_UNPAID,
                'document_type' => in_array(($data['document_type'] ?? 'invoice'), ['invoice','estimate','proforma'], true) ? ($data['document_type'] ?? 'invoice') : 'invoice',
                'converted_from_id' => $data['converted_from_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'tax_inclusive' => (bool) ($data['tax_inclusive'] ?? false),
                'reverse_charge' => (bool) ($data['reverse_charge'] ?? false),
                'theme' => $data['theme'] ?? ($tenant->business_type === 'driving_school' ? 'driving-school' : 'default'),
            ] + $this->invoiceSnapshot($tenant, $party, $taxContext));

            $invoice->items()->createMany($calc['lines']);

            if ($adjustmentPaise !== 0) {
                InvoiceAdjustment::create([
                    'invoice_id' => $invoice->id,
                    'amount_paise' => $adjustmentPaise,
                    'reason' => $adjustmentReason,
                    'notes' => $data['adjustment_notes'] ?? null,
                    'created_by' => $data['adjustment_created_by'] ?? null,
                ]);
            }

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
        $refunded = 0;
        if (Schema::hasTable('payable_payments')) {
            $refunded = (int) PayablePayment::where('payee_type', Party::class)
                ->where('payee_id', $party->id)->where('kind', PayablePayment::KIND_REFUND)
                ->sum('amount_paise');
        }
        $advance = $received - $allocated - $refunded;

        if ($advance <= 0) {
            return;
        }

        $payments = Payment::where('party_id', $party->id)
            ->orderBy('paid_on')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $remainingDue = $invoice->duePaise();
        $applied = 0;

        $advanceLeft = $advance;
        foreach ($payments as $payment) {
            if ($remainingDue <= 0 || $advanceLeft <= 0) {
                break;
            }

            $alreadyAllocated = (int) PaymentAllocation::where('payment_id', $payment->id)->sum('amount_paise');
            $unallocated = (int) $payment->amount_paise - $alreadyAllocated;

            if ($unallocated <= 0) {
                continue;
            }

            $take = min($unallocated, $remainingDue, $advanceLeft);
            $advanceLeft -= $take;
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
            $tenant = $this->tenants->get() ?? throw new InvalidArgumentException('No active tenant.');
            $originalPartyId = (int) $locked->party_id;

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
                if (array_key_exists('theme', $data)) {
                    $theme = $data['theme'];
                    if (! in_array($theme, ['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'], true)) {
                        throw new InvalidArgumentException('Unknown invoice theme.');
                    }
                    $locked->theme = $theme;
                }
                $locked->save();

                return $locked;
            }

            $party = $locked->party;
            if (! empty($data['party_id'])) {
                $party = Party::whereKey($data['party_id'])->lockForUpdate()->first();
                if ($party === null) {
                    throw new InvalidArgumentException('Customer not found for this business.');
                }

                $locked->party_id = (int) $data['party_id'];
            }

            if (! empty($data['issue_date'])) {
                $locked->issue_date = Carbon::parse($data['issue_date'])->toDateString();
            }

            $taxInclusive = array_key_exists('tax_inclusive', $data)
                ? (bool) $data['tax_inclusive']
                : (bool) $locked->tax_inclusive;

            $partyChanged = (int) $party->id !== $originalPartyId;
            $taxContext = $this->taxContext(
                $tenant,
                $party,
                array_key_exists('place_of_supply_code', $data)
                    ? $data['place_of_supply_code']
                    : ($partyChanged ? null : $locked->place_of_supply_code)
            );
            $lines = $data['lines'] ?? $locked->items->map(fn (InvoiceItem $item) => [
                'description' => $item->description,
                'hsn_sac_code' => $item->hsn_sac_code,
                'qty' => $item->qty,
                'unit' => $item->unit,
                'rate' => Money::rupees((int) $item->rate_paise),
                'mrp_paise' => (int) $item->mrp_paise,
                'gst_rate' => $item->gst_rate,
            ])->all();
            $this->ensureHsnSac($lines, $tenant);

            if ($lines !== []) {
                $calc = InvoiceCalculator::calculate($lines, $taxInclusive, $taxContext['supply_type']);

                $locked->subtotal_paise = $calc['subtotal_paise'];
                $locked->tax_paise = $calc['tax_paise'];
                $locked->cgst_paise = $calc['cgst_paise'];
                $locked->sgst_paise = $calc['sgst_paise'];
                $locked->igst_paise = $calc['igst_paise'];
                $adjustmentPaise = (int) $locked->adjustments()->sum('amount_paise');
                $locked->total_paise = $calc['total_paise'] + $adjustmentPaise;
                $locked->tax_inclusive = $taxInclusive;

                $locked->items()->delete();
                $locked->items()->createMany($calc['lines']);
            }

            $locked->reverse_charge = (bool) ($data['reverse_charge'] ?? $locked->reverse_charge);
            if (array_key_exists('theme', $data)) {
                $theme = $data['theme'];
                if (! in_array($theme, ['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'], true)) {
                    throw new InvalidArgumentException('Unknown invoice theme.');
                }
                $locked->theme = $theme;
            }
            $locked->place_of_supply_code = $taxContext['place_of_supply_code'];
            $locked->supply_type = $taxContext['supply_type'];
            foreach ($this->invoiceSnapshot($tenant, $party, $taxContext) as $key => $value) {
                $locked->{$key} = $value;
            }
            $locked->save();

            return $locked;
        });
    }

    /**
     * @return array{place_of_supply_code:?string, supply_type:string, supplier_state_code:?string}
     */
    private function taxContext(Tenant $tenant, Party $party, ?string $requestedPlace): array
    {
        $supplierState = filled($tenant->gstin) ? Gstin::stateCode((string) $tenant->gstin) : null;
        if ($supplierState !== null && ! IndianStates::contains($supplierState)) {
            throw new InvalidArgumentException('The business GSTIN has an unsupported state code.');
        }
        if (filled($tenant->gstin) && ! Gstin::isValid((string) $tenant->gstin)) {
            throw new InvalidArgumentException('The business GSTIN is invalid. Update it in Settings before issuing a GST invoice.');
        }

        $recipientState = $party->state_code
            ?: (filled($party->gstin) ? Gstin::stateCode((string) $party->gstin) : null);
        $place = $requestedPlace ?: $recipientState ?: $supplierState;

        if ($place !== null && ! IndianStates::contains($place)) {
            throw new InvalidArgumentException('Select a valid place of supply state.');
        }

        return [
            'place_of_supply_code' => $place,
            'supplier_state_code' => $supplierState,
            'supply_type' => $supplierState !== null && $place !== null && $supplierState !== $place
                ? 'inter_state'
                : 'intra_state',
        ];
    }

    /**
     * GST-registered suppliers need a configured HSN/SAC code for every taxable invoice line.
     *
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function ensureHsnSac(array $lines, Tenant $tenant): void
    {
        if (! filled($tenant->gstin)) {
            return;
        }
        if (! filled($tenant->address)) {
            throw new InvalidArgumentException('Add the business address in Settings before issuing a GST invoice.');
        }

        foreach ($lines as $index => $line) {
            if ((float) ($line['gst_rate'] ?? 0) > 0
                && ! preg_match('/^\d{4}(?:\d{2}){0,2}$/', trim((string) ($line['hsn_sac_code'] ?? '')))) {
                throw new InvalidArgumentException('Line '.($index + 1).': '.__('messages.taxable_code_required'));
            }
        }
    }

    /**
     * @param  array{place_of_supply_code:?string, supply_type:string, supplier_state_code:?string}  $taxContext
     * @return array<string, mixed>
     */
    private function invoiceSnapshot(Tenant $tenant, Party $party, array $taxContext): array
    {
        return [
            'supplier_name' => $tenant->name,
            'supplier_address' => $tenant->address,
            'supplier_phone' => $tenant->phone,
            'supplier_gstin' => $tenant->gstin,
            'recipient_name' => $party->name,
            'recipient_address' => $party->address,
            'recipient_phone' => $party->phone,
            'recipient_gstin' => $party->gstin,
            'place_of_supply_code' => $taxContext['place_of_supply_code'],
            'supply_type' => $taxContext['supply_type'],
        ];
    }

    /** Per-tenant, per-financial-year numbering: INV/2026-27/0001. */
    private function nextNumber(string $prefix, CarbonInterface $issued): string
    {
        $fy = FinancialYear::label($issued);

        $seq = InvoiceSequence::firstOrCreate(['fy' => $fy], ['last' => 0]);
        $seq = InvoiceSequence::whereKey($seq->getKey())->lockForUpdate()->firstOrFail();
        $seq->last = $seq->last + 1;
        $seq->save();

        $number = sprintf('%s/%s/%04d', $prefix, $fy, $seq->last);
        if (strlen($number) > 16) {
            throw new InvalidArgumentException('Invoice number would exceed 16 characters. Shorten the invoice prefix before issuing another invoice.');
        }

        return $number;
    }

    /**
     * Signed money adjustment (discount / write-off / cancellation retention):
     * moves total_paise by $deltaPaise (negative reduces what is owed) and
     * records an audit row. Allowed on unpaid/partial/paid invoices as long
     * as the new total never drops below what has already been paid.
     */
    public function applyAdjustment(Invoice $invoice, int $deltaPaise, string $reason, ?string $notes = null, ?int $userId = null): Invoice
    {
        if ($deltaPaise === 0) {
            throw new InvalidArgumentException('Adjustment amount must not be zero.');
        }
        if (! in_array($reason, InvoiceAdjustment::REASONS, true)) {
            throw new InvalidArgumentException('Unknown adjustment reason.');
        }

        return DB::transaction(function () use ($invoice, $deltaPaise, $reason, $notes, $userId) {
            $locked = Invoice::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === Invoice::STATUS_VOID) {
                throw new InvalidArgumentException('Voided invoices cannot be adjusted.');
            }

            $newTotal = $locked->total_paise + $deltaPaise;
            // Cancellation retention may legitimately drop the total below what
            // was paid: the excess is refunded outbound, keeping balances true.
            if ($newTotal < 0 || ($reason !== 'cancellation' && $newTotal < $locked->paid_paise)) {
                throw new InvalidArgumentException('Adjustment would reduce the total below the amount already paid.');
            }

            $locked->total_paise = $newTotal;
            $locked->status = $this->statusFor($locked);
            $locked->save();

            InvoiceAdjustment::create([
                'invoice_id' => $locked->id, 'amount_paise' => $deltaPaise,
                'reason' => $reason, 'notes' => $notes, 'created_by' => $userId,
            ]);

            return $locked->refresh();
        });
    }

    private function statusFor(Invoice $invoice): string
    {
        if ($invoice->paid_paise <= 0) {
            return Invoice::STATUS_UNPAID;
        }

        return $invoice->paid_paise >= $invoice->total_paise
            ? Invoice::STATUS_PAID
            : Invoice::STATUS_PARTIAL;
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
        if (! class_exists(SaleLine::class)
            || ! Schema::hasTable('sale_lines')
            || ! Schema::hasTable('batches')) {
            return;
        }

        $saleLines = SaleLine::where('invoice_id', $invoice->id)
            ->orderBy('batch_id')
            ->orderBy('id')
            ->get();

        foreach ($saleLines as $line) {
            if (! class_exists(Batch::class)) {
                return;
            }

            $batch = Batch::whereKey($line->batch_id)->lockForUpdate()->first();

            if ($batch !== null) {
                $batch->qty_in_stock = (int) $batch->qty_in_stock + (int) $line->qty;
                $batch->save();
            }
        }

        if (class_exists(Refill::class) && Schema::hasTable('refills')) {
            if (Schema::hasColumn('refills', 'invoice_id')) {
                Refill::where('invoice_id', $invoice->id)
                    ->whereIn('status', ['pending', 'reminded'])
                    ->update(['status' => 'done']);
            } elseif (Schema::hasColumn('refills', 'sale_line_id') && $saleLines->isNotEmpty()) {
                Refill::whereIn('sale_line_id', $saleLines->pluck('id'))
                    ->whereIn('status', ['pending', 'reminded'])
                    ->update(['status' => 'done']);
            }
        }
    }
}

