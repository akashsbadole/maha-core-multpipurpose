<?php

namespace App\Agri\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Agri\Models\CreditSale;
use App\Agri\Models\Product;
use App\Agri\Models\Season;
use App\Agri\Support\SeasonRecovery;
use App\Agri\Support\StockCheck;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreditSaleService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    /**
     * @param  array<int,array{product_id:int, qty:string|float}>  $lines
     */
    public function sell(Party $farmer, ?Season $season, array $lines, ?string $expectedRecoveryOn = null, string|float $discountPct = 0, ?string $discountUntilOn = null): CreditSale
    {
        if ($lines === []) {
            throw new InvalidArgumentException(__('agri.lines_required'));
        }

        return DB::transaction(function () use ($farmer, $season, $lines, $expectedRecoveryOn, $discountPct, $discountUntilOn) {
            $invoiceLines = [];
            foreach ($lines as $line) {
                $product = Product::whereKey($line['product_id'])->lockForUpdate()->firstOrFail();
                if (! StockCheck::canSell((float) $product->qty_in_stock, $line['qty'])) {
                    throw new InvalidArgumentException(__('agri.insufficient_stock', ['name' => $product->name]));
                }
                if ($product->isExpired()) {
                    throw new InvalidArgumentException(__('agri.expired_batch', ['name' => $product->name]));
                }
                $product->qty_in_stock = StockCheck::afterSale((float) $product->qty_in_stock, $line['qty']);
                $product->save();

                $invoiceLines[] = [
                    'description' => $product->name . ' (' . $product->batch_no . ')',
                    'qty' => $line['qty'],
                    'rate' => Money::rupees((int) $product->rate_paise),
                    'gst_rate' => number_format((float) $product->gst_rate, 2, '.', ''),
                ];
            }

            $invoice = $this->invoices->create($farmer, [
                'issue_date' => today()->toDateString(),
                'due_date' => $expectedRecoveryOn,
                'lines' => $invoiceLines,
            ]);

            return CreditSale::create([
                'invoice_id' => $invoice->id,
                'season_id' => $season?->id,
                'expected_recovery_on' => $expectedRecoveryOn,
                'discount_pct' => $discountPct,
                'discount_until_on' => $discountUntilOn,
            ]);
        });
    }

    /**
     * Collect money, applying the early-payment cash discount when paying the
     * full discounted amount on/before the discount date.
     */
    public function collect(Invoice $invoice, string|int|float $rupees, string $method, string $paidOn): Invoice
    {
        return DB::transaction(function () use ($invoice, $rupees, $method, $paidOn) {
            $locked = Invoice::whereKey($invoice->getKey())->lockForUpdate()->with('party')->firstOrFail();
            $sale = CreditSale::where('invoice_id', $locked->id)->first();
            $amount = Money::toPaise($rupees);

            if ($sale && (float) $sale->discount_pct > 0 && $sale->discount_until_on
                && $paidOn <= $sale->discount_until_on->toDateString()) {
                $due = $locked->duePaise();
                $discount = (int) round($due * (float) $sale->discount_pct / 100);
                if ($discount > 0 && $amount >= $due - $discount) {
                    $locked = $this->invoices->applyAdjustment($locked, -$discount, 'cash_discount');
                    $amount = min($amount, $locked->duePaise());
                }
            }

            if ($amount > 0 && $locked->duePaise() > 0) {
                $this->payments->record($locked->party, min($amount, $locked->duePaise()), [
                    'method' => $method, 'paid_on' => $paidOn,
                ], $locked->id);
            }

            return $locked->fresh();
        });
    }

    public function writeOff(Invoice $invoice, string|int|float $rupees, ?string $notes = null): Invoice
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('agri.amount_positive'));
        }

        return $this->invoices->applyAdjustment($invoice, -$amount, 'write_off', $notes);
    }

    public function promise(Invoice $invoice, string $date): void
    {
        CreditSale::where('invoice_id', $invoice->id)->update(['promised_on' => $date]);
    }

    /** @return array<string, array{sales: \Illuminate\Database\Eloquent\Collection}> open sales bucketed by age of invoice */
    public function seasonAgeing(?Season $season): array
    {
        $sales = CreditSale::open()->with(['invoice.party'])
            ->when($season, fn ($q) => $q->where('season_id', $season->id))
            ->get();

        $buckets = ['0-30' => [], '31-60' => [], '61-90' => [], '90+' => []];
        foreach ($sales as $sale) {
            $days = (int) $sale->invoice->issue_date->diffInDays(today());
            $key = $days <= 30 ? '0-30' : ($days <= 60 ? '31-60' : ($days <= 90 ? '61-90' : '90+'));
            $buckets[$key][] = $sale;
        }

        return $buckets;
    }

    /** Village => open due paise, for planning recovery visits. */
    public function villageOutstanding(): array
    {
        $sales = CreditSale::open()->with(['invoice.party'])->get();
        $villageByParty = \App\Agri\Models\FarmerProfile::pluck('village', 'party_id');
        $out = [];
        foreach ($sales as $sale) {
            $farmer = $sale->invoice->party;
            $village = $farmer ? ($villageByParty[$farmer->id] ?? __('agri.unknown_village')) : __('agri.unknown_village');
            $out[$village] = ($out[$village] ?? 0) + $sale->invoice->duePaise();
        }
        arsort($out);

        return $out;
    }

    public function seasonSummary(Season $season): array
    {
        $invoices = Invoice::whereHas('agriCreditSale', fn ($q) => $q->where('season_id', $season->id))
            ->where('status', '<>', Invoice::STATUS_VOID)->get();

        $paid = (int) $invoices->sum('paid_paise');
        $badDebt = (int) abs(\App\Models\InvoiceAdjustment::where('reason', 'write_off')
            ->whereIn('invoice_id', $invoices->pluck('id'))->sum('amount_paise'));
        // Gross sales: current totals are already net of write-off adjustments.
        $sales = (int) $invoices->sum('total_paise') + $badDebt;

        return [
            'sales_paise' => $sales,
            'paid_paise' => $paid,
            'bad_debt_paise' => $badDebt,
            'recovery_pct' => SeasonRecovery::recoveryPct($sales, $paid),
        ];
    }
}
