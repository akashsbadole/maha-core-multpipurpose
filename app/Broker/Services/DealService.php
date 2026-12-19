<?php

namespace App\Broker\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Support\Money;
use App\Broker\Models\Deal;
use App\Broker\Models\Lead;
use App\Broker\Models\Property;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DealService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function close(Lead $lead, ?Property $property, Party $party, string|int|float $commissionPct, ?string $dueOn = null, ?string $manualAmountRupees = null, string $gstRate = '0'): Deal
    {
        return DB::transaction(function () use ($lead, $property, $party, $commissionPct, $dueOn, $manualAmountRupees, $gstRate) {
            $lockedLead = Lead::whereKey($lead->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedLead->stage === 'closed') {
                throw new InvalidArgumentException(__('broker.deal_already_closed'));
            }
            $lead = $lockedLead;

            $pct = (float) $commissionPct;
            if ($property !== null) {
                $amount = (int) round($property->price_paise * $pct / 100);
            } else {
                if ($manualAmountRupees === null || $manualAmountRupees === '') {
                    throw new InvalidArgumentException(__('broker.commission_amount_required'));
                }
                $amount = Money::toPaise($manualAmountRupees);
            }
            if ($amount < 0) {
                throw new InvalidArgumentException(__('broker.commission_amount_required'));
            }

            $invoice = null;
            if ($amount > 0) {
                $invoice = $this->invoices->create($party, [
                    'issue_date' => today()->toDateString(),
                    'due_date' => $dueOn,
                    'lines' => [[
                        'description' => __('broker.commission') . ' — ' . ($property?->title ?? $lead->name),
                        'qty' => 1, 'rate' => Money::rupees($amount), 'gst_rate' => $gstRate,
                    ]],
                    'theme' => 'default',
                ]);
            }

            $deal = Deal::create([
                'lead_id' => $lead->id,
                'property_id' => $property?->id,
                'party_id' => $party->id,
                'commission_pct' => $pct,
                'commission_paise' => $amount,
                'gst_rate' => $gstRate,
                'due_on' => $dueOn,
                'invoice_id' => $invoice?->id,
            ]);

            $lead->update(['stage' => 'closed']);
            $property?->update(['status' => 'closed']);

            return $deal->refresh();
        });
    }
}
