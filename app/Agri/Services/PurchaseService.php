<?php

namespace App\Agri\Services;

use App\Models\Party;
use App\Services\PayableService;
use App\Support\Money;
use App\Agri\Models\Product;
use App\Agri\Models\Purchase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    /**
     * @param  array{name:string, category:string, batch_no:string, expiry_on?:?string, gst_rate?:string, rate:mixed} $product
     */
    public function record(Party $company, array $product, string|int|float $qty, ?string $companyInvoiceNo, string $receivedOn): Purchase
    {
        if ((float) $qty <= 0) {
            throw new InvalidArgumentException(__('agri.qty_positive'));
        }

        return DB::transaction(function () use ($company, $product, $qty, $companyInvoiceNo, $receivedOn) {
            $batch = Product::where('name', trim($product['name']))
                ->where('batch_no', trim($product['batch_no']))
                ->lockForUpdate()->first();

            $ratePaise = Money::toPaise($product['rate']);
            if ($batch) {
                $batch->qty_in_stock = round((float) $batch->qty_in_stock + (float) $qty, 3);
                $batch->rate_paise = $ratePaise;
                $batch->save();
            } else {
                $batch = Product::create([
                    'name' => trim($product['name']),
                    'category' => $product['category'],
                    'batch_no' => trim($product['batch_no']),
                    'expiry_on' => $product['expiry_on'] ?? null,
                    'gst_rate' => $product['gst_rate'] ?? '0',
                    'rate_paise' => $ratePaise,
                    'qty_in_stock' => (float) $qty,
                    'active' => true,
                ]);
            }

            $purchase = Purchase::create([
                'company_party_id' => $company->id,
                'product_id' => $batch->id,
                'qty' => $qty,
                'rate_paise' => $ratePaise,
                'company_invoice_no' => $companyInvoiceNo,
                'received_on' => $receivedOn,
            ]);

            $amount = (int) round((float) $qty * $ratePaise);
            if ($amount > 0) {
                $payable = $this->payables->recordPayable($company, $amount, null, $purchase);
                $purchase->update(['payable_id' => $payable->id]);
            }

            return $purchase->refresh();
        });
    }
}
