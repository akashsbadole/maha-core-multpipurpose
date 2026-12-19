<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;

/** Retail fast-bill items, promises and a sample sale. */
class RetailSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for retail seeding.');
        $support = app(DemoSeederSupport::class);

        $items = [
            ['name' => 'ऐसी दवा (साइज़ 20)', 'unit' => 'strip', 'rate' => 14500, 'gst' => 12],
            ['name' => 'हार्डवेअर बॉल्ड', 'unit' => 'pcs', 'rate' => 32500, 'gst' => 18],
            ['name' => 'किराना सामान - १', 'unit' => 'kg', 'rate' => 12000, 'gst' => 0],
            ['name' => 'किराना सामान - २', 'unit' => 'kg', 'rate' => 28000, 'gst' => 5],
            ['name' => 'सिलाई मशीन फुटमेट', 'unit' => 'metre', 'rate' => 45000, 'gst' => 28],
            ['name' => 'ग्राहक सेवा शुल्क', 'unit' => 'service', 'rate' => 50000, 'gst' => 18],
        ];

        foreach ($items as $i => $item) {
            $support->row('retail_items', [
                'tenant_id' => $tenant->id,
                'name' => $item['name'],
                'unit' => $item['unit'],
                'rate_paise' => $item['rate'],
                'gst_rate' => $item['gst'],
                'active' => true,
            ], 'retail_item', "retail-item-{$i}");
        }

        $party = $support->party('श्री. पाटील स्टोअर्स', [
            'address' => '12, Market Road, Pune - 411001',
        ]);

        $invoice = $support->invoice($party, [
            ['description' => 'हार्डवेअर बॉल्ड', 'qty' => 2, 'rate' => '325', 'gst_rate' => '18', 'hsn_sac_code' => '8471'],
            ['description' => 'किराना सामान - १', 'qty' => 5, 'rate' => '120', 'gst_rate' => '0'],
        ], [
            'issue_date' => today()->subDays(12)->toDateString(),
            'due_date' => today()->addDays(18)->toDateString(),
            'notes' => 'Demo retail fast bill',
        ], 'retail-invoice-1');

        $support->row('promises', [
            'tenant_id' => $tenant->id,
            'party_id' => $party->id,
            'promised_on' => today()->subDays(3)->toDateString(),
            'note' => 'Pending order pickup',
            'status' => 'pending',
        ], 'promise', 'retail-promise-overdue');

        $support->row('promises', [
            'tenant_id' => $tenant->id,
            'party_id' => $party->id,
            'promised_on' => today()->toDateString(),
            'note' => 'Pickup today',
            'status' => 'pending',
        ], 'promise', 'retail-promise-today');

        $support->row('promises', [
            'tenant_id' => $tenant->id,
            'party_id' => $party->id,
            'promised_on' => today()->addDays(10)->toDateString(),
            'note' => 'Future order',
            'status' => 'pending',
        ], 'promise', 'retail-promise-future');

        $support->row('promises', [
            'tenant_id' => $tenant->id,
            'party_id' => $party->id,
            'promised_on' => today()->subDays(20)->toDateString(),
            'note' => 'Order delivered',
            'status' => 'fulfilled',
            'fulfilled_at' => now()->subDays(18)->toDateTimeString(),
        ], 'promise', 'retail-promise-fulfilled');

        $support->row('promises', [
            'tenant_id' => $tenant->id,
            'party_id' => $party->id,
            'promised_on' => today()->addDays(5)->toDateString(),
            'note' => 'Cancelled request',
            'status' => 'cancelled',
        ], 'promise', 'retail-promise-cancelled');

        $support->payment($party, (int) $invoice->total_paise, [
            'method' => 'cash',
            'paid_on' => today()->subDays(12)->toDateString(),
            'reference' => 'DEMO-RETAIL-PAY',
        ], 'retail-payment-1', $invoice->id);
    }
}