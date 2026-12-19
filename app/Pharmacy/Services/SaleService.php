<?php

namespace App\Pharmacy\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Pharmacy\Models\Batch;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Models\Refill;
use App\Pharmacy\Models\SaleLine;
use App\Pharmacy\Support\ExpiryDate;
use App\Pharmacy\Support\FefoAllocator;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaleService
{
    public const WALK_IN_NAME = 'रोख ग्राहक (Walk-in)';

    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    /** The shared customer used for anonymous counter sales. */
    public function walkIn(): Party
    {
        return Party::firstOrCreate(['name' => self::WALK_IN_NAME]);
    }

    /**
     * Sell medicines from the soonest-expiring batches, reduce stock, create a tax-inclusive
     * invoice, and (for cash/UPI) record payment against that invoice.
     *
     * @param  array<int, array{product_id:int, qty:int, refill_days?:?int}>  $lines
     * @param  'cash'|'upi'|'credit'  $mode
     *
     * @throws InsufficientStock
     */
    public function sell(?Party $party, array $lines, string $mode, ?string $dueDate = null): Invoice
    {
        if ($lines === []) {
            throw new InvalidArgumentException('At least one line is required.');
        }
        if ($mode === 'credit' && $party === null) {
            throw new InvalidArgumentException('Credit sales need a customer.');
        }
        if (! in_array($mode, ['cash', 'upi', 'credit'], true)) {
            throw new InvalidArgumentException('Unknown payment mode.');
        }

        return DB::transaction(function () use ($party, $lines, $mode, $dueDate) {
            $today = today()->toDateString();
            $named = $party !== null;
            $party ??= $this->walkIn();

            $invoiceLines = [];
            $soldRows = [];
            $refills = [];

            foreach ($lines as $line) {
                $product = Product::findOrFail($line['product_id']);
                $qty = (int) $line['qty'];

                $batches = Batch::where('product_id', $product->id)
                    ->where('qty_in_stock', '>', 0)
                    ->where('expiry_date', '>=', $today)
                    ->orderBy('expiry_date')->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $plan = FefoAllocator::allocate($qty, $batches->map(fn (Batch $b) => [
                    'id' => $b->id, 'expiry' => $b->expiry_date->toDateString(),
                    'stock' => $b->qty_in_stock, 'mrp_paise' => $b->mrp_paise,
                ])->all(), $today);

                if ($plan['short'] > 0) {
                    throw new InsufficientStock($product->name, $qty - $plan['short']);
                }

                $byId = $batches->keyBy('id');
                foreach ($plan['allocations'] as $a) {
                    $batch = $byId[$a['batch_id']];
                    $batch->decrement('qty_in_stock', $a['qty']); // applied now so a repeated product line sees the reduced stock

                    $invoiceLines[] = [
                        'description' => sprintf('%s — B:%s Exp %s', $product->name, $batch->batch_no, ExpiryDate::label($batch->expiry_date->toDateString())),
                        'qty' => $a['qty'],
                        'rate' => Money::rupees($a['mrp_paise']),
                        'gst_rate' => (string) $product->gst_rate,
                        'hsn_sac_code' => '9999',
                    ];
                    $soldRows[] = ['batch_id' => $batch->id, 'product_id' => $product->id, 'qty' => $a['qty'], 'mrp_paise' => $a['mrp_paise']];
                }

                if ($named && ! empty($line['refill_days'])) {
                    $refills[] = ['product_id' => $product->id, 'days' => (int) $line['refill_days']];
                }
            }

            $invoice = $this->invoices->create($party, [
                'issue_date' => $today,
                'due_date' => $mode === 'credit' ? $dueDate : null,
                'lines' => $invoiceLines,
                'tax_inclusive' => true,
                'theme' => 'minimal',
            ]);

            foreach ($soldRows as $row) {
                SaleLine::create($row + ['invoice_id' => $invoice->id]);
            }

            foreach ($refills as $r) {
                Refill::create([
                    'party_id' => $party->id, 'product_id' => $r['product_id'],
                    'due_on' => today()->addDays($r['days'])->toDateString(), 'status' => 'pending',
                ]);
            }

            if ($mode !== 'credit') {
                $due = $invoice->fresh()->duePaise();
                if ($due > 0) {
                    $this->payments->record($party, $due, ['method' => $mode, 'paid_on' => $today], $invoice->id);
                }
            }

            return $invoice->fresh();
        });
    }
}
