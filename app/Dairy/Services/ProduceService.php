<?php

namespace App\Dairy\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Services\PayableService;
use App\Support\Money;
use App\Dairy\Models\Commodity;
use App\Dairy\Models\DailyRate;
use App\Dairy\Models\Slip;
use App\Dairy\Support\SlipMath;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProduceService
{
    public function __construct(
        private readonly PayableService $payables,
        private readonly InvoiceService $invoices,
    ) {
    }

    public function recordRate(string $date, Commodity $commodity, string|int|float $rateRupees, string|int|float $hamaliRupees = 0, string|float $commissionPct = 0): DailyRate
    {
        return DailyRate::updateOrCreate(
            ['on_date' => $date, 'commodity_id' => $commodity->id],
            [
                'rate_paise_per_kg' => Money::toPaise($rateRupees),
                'hamali_paise_per_kg' => Money::toPaise($hamaliRupees),
                'commission_pct' => $commissionPct,
            ],
        );
    }

    public function recordSlip(Party $farmer, ?Party $buyer, Commodity $commodity, string $date, string|float $grossKg, string|float $tareKg): Slip
    {
        return DB::transaction(function () use ($farmer, $buyer, $commodity, $date, $grossKg, $tareKg) {
            $rateRow = DailyRate::where('commodity_id', $commodity->id)
                ->whereDate('on_date', $date)->first();
            if (! $rateRow) {
                throw new InvalidArgumentException(__('dairy.no_daily_rate'));
            }

            $net = SlipMath::netKg($grossKg, $tareKg);
            $amount = SlipMath::amountPaise($net, (int) $rateRow->rate_paise_per_kg);
            $hamali = (int) round((float) $net * (int) $rateRow->hamali_paise_per_kg);
            $commission = (int) round($amount * (float) $rateRow->commission_pct / 100);

            $slip = Slip::create([
                'farmer_party_id' => $farmer->id,
                'buyer_party_id' => $buyer?->id,
                'commodity_id' => $commodity->id,
                'on_date' => $date,
                'gross_kg' => $grossKg,
                'tare_kg' => $tareKg,
                'net_kg' => $net,
                'rate_paise_per_kg' => $rateRow->rate_paise_per_kg,
                'amount_paise' => $amount,
                'hamali_paise' => $hamali,
                'commission_paise' => $commission,
            ]);

            $owed = $slip->farmerPayablePaise();
            if ($owed > 0) {
                $this->payables->recordPayable($farmer, $owed, $date, $slip);
            }

            return $slip->refresh();
        });
    }

    /** One invoice to the buyer for several slips (amount before hamali/commission). */
    public function invoiceBuyer(array $slipIds, Party $buyer, string $issueDate): Invoice
    {
        return DB::transaction(function () use ($slipIds, $buyer, $issueDate) {
            $slips = Slip::whereIn('id', $slipIds)->whereNull('invoice_id')->lockForUpdate()->get();
            if ($slips->isEmpty()) {
                throw new InvalidArgumentException(__('dairy.no_slips_selected'));
            }
            foreach ($slips as $slip) {
                if ($slip->buyer_party_id !== null && (int) $slip->buyer_party_id !== $buyer->id) {
                    throw new InvalidArgumentException(__('dairy.buyer_mismatch'));
                }
            }

            $lines = $slips->map(fn ($s) => [
                'description' => $s->commodity->name . ' — ' . rtrim(rtrim((string) $s->net_kg, '0'), '.') . ' kg',
                'qty' => (float) $s->net_kg,
                'rate' => Money::rupees((int) $s->rate_paise_per_kg),
                'gst_rate' => '0',
            ])->all();

            $invoice = $this->invoices->create($buyer, [
                'issue_date' => $issueDate,
                'lines' => $lines,
            ]);

            foreach ($slips as $slip) {
                $slip->update(['buyer_party_id' => $buyer->id, 'invoice_id' => $invoice->id]);
            }

            return $invoice;
        });
    }
}
