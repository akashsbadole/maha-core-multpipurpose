<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Tailor profiles, workers, fabrics, orders, order items and settings. */
class TailorSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for tailor seeding.');
        $support = app(DemoSeederSupport::class);

        $workers = [];
        foreach (['स. कुलकर्णी', 'र. शिंदे', 'व. जाधव', 'त. पाटील'] as $i => $name) {
            $workers[] = $support->row('tailor_workers', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'phone' => '9860000'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'piece_rate_paise' => 18000 + $i * 4000,
            ], 'tailor_worker', "tailor-worker-{$i}");
        }

        $fabrics = [];
        foreach (['कपड़ा - लीनन', 'कपड़ा - कॉटॉन', 'सिल्क - गुलाबी', 'शर्ट फेब्रिक'] as $i => $name) {
            $fabrics[] = $support->row('tailor_fabrics', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'qty_meters' => 120 - $i * 15,
                'rate_paise_per_meter' => 35000 + $i * 5000,
            ], 'tailor_fabric', "tailor-fabric-{$i}");
        }

        $support->row('tailor_settings', [
            'tenant_id' => $tenant->id,
            'daily_capacity' => 12,
        ], 'tailor_settings', 'tailor-settings-1');

        $parties = [];
        for ($i = 1; $i <= 8; $i++) {
            $parties[] = $support->party("टेलर ग्राहक $i", [
                'address' => "Flat $i, Demo Tailor Nagar, Pune - 411001",
                'phone' => '9860010'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        $profiles = [];
        for ($i = 0; $i < 4; $i++) {
            $profiles[] = $support->row('tailor_profiles', [
                'tenant_id' => $tenant->id,
                'party_id' => $parties[$i]->id,
                'garment_type' => ['shirt', 'pants', 'saree'][$i % 3],
                'fields' => json_encode(['length' => '42 inch', 'shoulder' => '40 inch']),
                'design_notes' => 'Demo measurements',
            ], 'tailor_profile', "tailor-profile-{$i}");
        }

        $orderDefs = [
            ['garment' => 'shirt', 'status' => 'delivered', 'days' => 30, 'type' => 'standard', 'deposit' => 100000, 'rush' => 0],
            ['garment' => 'pants', 'status' => 'ready', 'days' => 7, 'type' => 'standard', 'deposit' => 50000, 'rush' => 20],
            ['garment' => 'saree', 'status' => 'stitching', 'days' => 12, 'type' => 'standard', 'deposit' => 0, 'rush' => 0],
            ['garment' => 'shirt', 'status' => 'cutting', 'days' => 3, 'type' => 'readymade', 'deposit' => 75000, 'rush' => 50],
            ['garment' => 'pants', 'status' => 'received', 'days' => 45, 'type' => 'rental', 'deposit' => 25000, 'rush' => 0],
            ['garment' => 'saree', 'status' => 'finishing', 'days' => 18, 'type' => 'standard', 'deposit' => 150000, 'rush' => 10],
            ['garment' => 'shirt', 'status' => 'ready', 'days' => 2, 'type' => 'standard', 'deposit' => 0, 'rush' => 0],
            ['garment' => 'pants', 'status' => 'delivered', 'days' => 60, 'type' => 'standard', 'deposit' => 125000, 'rush' => 0],
        ];

        $orderIds = [];
        foreach ($orderDefs as $i => $def) {
            $originalId = $i === 6 ? $orderIds[0] : null;
            $orderId = $support->row('tailor_orders', [
                'tenant_id' => $tenant->id,
                'party_id' => $parties[$i % count($parties)]->id,
                'garment_type' => $def['garment'],
                'fabric_source' => $i % 4 === 0 ? 'shop' : 'customer',
                'delivery_on' => today()->subDays(60 - $def['days'])->toDateString(),
                'trial_on' => today()->subDays(20 + ($i % 10))->toDateString(),
                'order_type' => $def['type'],
                'deposit_paise' => $def['deposit'],
                'gst_rate' => 18,
                'status' => $def['status'],
                'rush_pct' => $def['rush'],
                'worker_id' => $workers[$i % count($workers)],
                'original_order_id' => $originalId,
                'profile_id' => $profiles[$i % count($profiles)],
            ], 'tailor_order', "tailor-order-{$i}");
            $orderIds[] = $orderId;

            if ($i % 2 === 0) {
                $party = $parties[$i % count($parties)];
                $invoice = $support->invoice($party, [
                    ['description' => 'Tailor order '.$def['garment'], 'qty' => 1, 'rate' => '150000', 'gst_rate' => '18', 'hsn_sac_code' => '9999'],
                ], [
                    'issue_date' => today()->subDays(45)->toDateString(),
                    'due_date' => today()->addDays(15)->toDateString(),
                    'notes' => 'Demo tailor order invoice',
                ], "tailor-invoice-{$i}");

                DB::table('tailor_orders')->where('id', $orderId)->update(['invoice_id' => $invoice->id]);
            }

            for ($j = 0; $j < 2; $j++) {
                $support->row('tailor_order_items', [
                    'tenant_id' => $tenant->id,
                    'order_id' => $orderId,
                    'garment_type' => $def['garment'],
                    'fabric_id' => $fabrics[($i + $j) % count($fabrics)],
                    'fabric_meters' => 2.5 + $j,
                    'description' => 'Demo garment item '.($j + 1),
                    'charge_paise' => 250000 + $j * 10000,
                    'worker_id' => $workers[($i + $j) % count($workers)],
                    'piece_rate_paise' => 20000 + $j * 3000,
                    'completed_on' => $j === 0 ? today()->subDays(5)->toDateString() : null,
                ], 'tailor_order_item', "tailor-order-item-{$i}-{$j}");
            }
        }
    }
}