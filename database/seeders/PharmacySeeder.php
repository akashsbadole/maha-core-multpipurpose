<?php

namespace Database\Seeders;

use App\Pharmacy\Services\SaleService;
use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;

/** Pharmacy catalogue, batches (including expired/low stock) and sales/refills. */
class PharmacySeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for pharmacy seeding.');
        $support = app(DemoSeederSupport::class);

        $products = [
            ['name' => 'पैरासिटामोल 500', 'unit' => 'strip', 'gst' => 12, 'reorder' => 20],
            ['name' => 'पेनिसिलिन सिरप', 'unit' => 'bottle', 'gst' => 12, 'reorder' => 10],
            ['name' => 'विटामिन D3 कैप्सूल', 'unit' => 'strip', 'gst' => 12, 'reorder' => 30],
            ['name' => 'ऑस्ट्रोसिटिन 500', 'unit' => 'strip', 'gst' => 12, 'reorder' => 15],
            ['name' => 'सिर जुगाई क्रीम', 'unit' => 'tube', 'gst' => 12, 'reorder' => 8],
            ['name' => 'जल की बोतल 1 लिटर', 'unit' => 'bottle', 'gst' => 0, 'reorder' => 50],
            ['name' => 'सैनिटाइज़र लोशन', 'unit' => 'litre', 'gst' => 12, 'reorder' => 12],
            ['name' => 'कान की ड्रॉप्स', 'unit' => 'bottle', 'gst' => 12, 'reorder' => 6],
            ['name' => 'बेसिन पाउडर', 'unit' => 'kg', 'gst' => 0, 'reorder' => 5],
            ['name' => 'टेप प्लास्ट्री', 'unit' => 'roll', 'gst' => 12, 'reorder' => 25],
        ];

        foreach ($products as $i => $product) {
            $support->row('products', [
                'tenant_id' => $tenant->id,
                'name' => $product['name'],
                'unit' => $product['unit'],
                'gst_rate' => $product['gst'],
                'reorder_level' => $product['reorder'],
                'active' => true,
            ], 'product', "pharmacy-product-{$i}");

            $batches = [
                ['no' => 'B'.($i + 1).'A', 'expiry' => today()->subDays(120)->toDateString(), 'mrp' => 15000 + $i * 1000, 'qty' => 40 + $i],
                ['no' => 'B'.($i + 1).'B', 'expiry' => today()->addDays(90)->toDateString(), 'mrp' => 16000 + $i * 1000, 'qty' => 12 + ($i % 4)],
                ['no' => 'B'.($i + 1).'C', 'expiry' => today()->addDays(400)->toDateString(), 'mrp' => 17000 + $i * 1000, 'qty' => 0],
            ];

            foreach ($batches as $j => $batch) {
                $support->row('batches', [
                    'tenant_id' => $tenant->id,
                    'product_id' => \App\Pharmacy\Models\Product::where('tenant_id', $tenant->id)->where('name', $product['name'])->firstOrFail()->id,
                    'batch_no' => $batch['no'],
                    'expiry_date' => $batch['expiry'],
                    'mrp_paise' => $batch['mrp'],
                    'purchase_paise' => (int) floor($batch['mrp'] * 0.72),
                    'qty_in_stock' => $batch['qty'],
                ], 'batch', "pharmacy-batch-{$i}-{$j}");
            }
        }

        $party = $support->party('श्री. पाटील स्टोअर्स', [
            'address' => '12, Market Road, Pune - 411001',
            'gstin' => $support->gstin('27'),
            'state_code' => '27',
        ]);

        $products = \App\Pharmacy\Models\Product::where('tenant_id', $tenant->id)->orderBy('id')->get();
        $first = $products->first();
        $second = $products->skip(1)->first();

        $sale1 = $support->withModel('pharmacy_sale', 'sale-1', fn () => app(SaleService::class)->sell($party, [
            ['product_id' => $first->id, 'qty' => 2],
            ['product_id' => $second->id, 'qty' => 1],
        ], 'cash'));

        $support->withModel('pharmacy_sale', 'sale-2', fn () => app(SaleService::class)->sell($party, [
            ['product_id' => $products->skip(2)->first()->id, 'qty' => 1],
        ], 'upi'));

        $support->withModel('pharmacy_sale', 'sale-3', fn () => app(SaleService::class)->sell($party, [
            ['product_id' => $products->skip(3)->first()->id, 'qty' => 3],
        ], 'credit', today()->addDays(30)->toDateString()));

        $refills = [
            ['party' => $party, 'product' => $first, 'due' => today()->addDays(10), 'status' => 'pending'],
            ['party' => $party, 'product' => $second, 'due' => today()->addDays(3), 'status' => 'reminded'],
            ['party' => $party, 'product' => $products->skip(4)->first(), 'due' => today()->subDays(2), 'status' => 'done'],
        ];

        foreach ($refills as $i => $refill) {
            $support->row('refills', [
                'tenant_id' => $tenant->id,
                'party_id' => $refill['party']->id,
                'product_id' => $refill['product']->id,
                'due_on' => $refill['due']->toDateString(),
                'status' => $refill['status'],
                'reminded_at' => $refill['status'] === 'reminded' ? now()->subDay()->toDateTimeString() : null,
            ], 'refill', "pharmacy-refill-{$i}");
        }

        // Keep one expired batch and one low-stock batch visible for the stock list.
        $expired = \App\Pharmacy\Models\Batch::where('tenant_id', $tenant->id)->orderBy('expiry_date')->first();
        if ($expired !== null && (int) $expired->qty_in_stock > 0) {
            $support->row('batches', [
                'tenant_id' => $tenant->id,
                'product_id' => $expired->product_id,
                'batch_no' => 'EXP-01',
                'expiry_date' => today()->subDays(30)->toDateString(),
                'mrp_paise' => 50000,
                'purchase_paise' => 30000,
                'qty_in_stock' => 3,
            ], 'batch', 'pharmacy-expired-edge');
        }
    }
}