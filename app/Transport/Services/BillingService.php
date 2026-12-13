<?php

namespace App\Transport\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Support\Money;
use App\Transport\Models\Lr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    /**
     * Raise ONE combined invoice for a consignor's unbilled "to_be_billed"
     * LRs (delivered or not). One line per LR (freight + loading + detention,
     * description carries the LR number); each LR is then linked to the invoice.
     *
     * @param  array<int,int>  $lrIds
     */
    public function billLrs(int $partyId, array $lrIds, string $issueDate): Invoice
    {
        $party = Party::whereKey($partyId)->first()
            ?? throw new InvalidArgumentException('Party not found for this business.');

        $ids = array_values(array_unique(array_map('intval', $lrIds)));
        if ($ids === []) {
            throw new InvalidArgumentException('Select at least one LR to bill.');
        }

        return DB::transaction(function () use ($party, $ids, $issueDate) {
            $lrs = Lr::whereIn('id', $ids)
                ->where('consignor_party_id', $party->id)
                ->where('freight_type', Lr::FREIGHT_TO_BE_BILLED)
                ->whereNull('invoice_id')
                ->orderBy('lr_date')->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lrs->isEmpty()) {
                throw new InvalidArgumentException('None of the selected LRs can be billed.');
            }

            $lines = [];
            foreach ($lrs as $lr) {
                $total = $lr->totalPaise();
                if ($total <= 0) {
                    continue;
                }
                $lines[] = [
                    'description' => 'Freight — LR ' . $lr->number . ' (' . $lr->from_place . ' → ' . $lr->to_place . ')',
                    'qty' => '1',
                    'rate' => Money::rupees($total),
                    'gst_rate' => '0',
                ];
            }

            if ($lines === []) {
                throw new InvalidArgumentException('Selected LRs have no freight to bill.');
            }

            $invoice = $this->invoices->create($party, [
                'issue_date' => $issueDate,
                'notes' => 'Transport freight — ' . $lrs->pluck('number')->implode(', '),
                'lines' => $lines,
            ]);

            foreach ($lrs as $lr) {
                $lr->update(['invoice_id' => $invoice->id]);
            }

            return $invoice;
        });
    }
}
