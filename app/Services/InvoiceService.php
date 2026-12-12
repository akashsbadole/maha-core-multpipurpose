<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceSequence;
use App\Models\Party;
use App\Support\FinancialYear;
use App\Support\InvoiceCalculator;
use App\Tenancy\TenantContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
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

            return $invoice;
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
        if ($invoice->status === Invoice::STATUS_VOID || $invoice->paid_paise > 0) {
            return false;
        }

        $invoice->update(['status' => Invoice::STATUS_VOID, 'voided_at' => now()]);

        return true;
    }
}
