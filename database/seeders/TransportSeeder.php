<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Transport vehicles, drivers, trips, LRs, expenses and maintenance. */
class TransportSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for transport seeding.');
        $support = app(DemoSeederSupport::class);

        $vehicles = [];
        foreach (['MH 12 AB 1234', 'MH 12 CD 5678', 'MH 12 EF 9012'] as $i => $registration) {
            $vehicles[] = $support->row('transport_vehicles', [
                'tenant_id' => $tenant->id,
                'registration' => $registration,
                'kind' => ['truck', 'pickup', 'lorry'][$i],
                'insurance_on' => today()->addDays(120)->toDateString(),
                'fitness_on' => today()->addDays(200)->toDateString(),
                'permit_on' => today()->addDays(300)->toDateString(),
                'puc_on' => today()->addDays(60)->toDateString(),
                'active' => true,
            ], 'transport_vehicle', "transport-vehicle-{$i}");
        }

        $drivers = [];
        foreach (['क. देवान', 'स. घोले', 'र. बारे'] as $i => $name) {
            $drivers[] = $support->row('transport_drivers', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'phone' => '9880020'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'licence_no' => 'MH'.rand(100000, 999999),
            ], 'transport_driver', "transport-driver-{$i}");
        }

        $trips = [];
        for ($i = 1; $i <= 8; $i++) {
            $trips[] = $support->row('transport_trips', [
                'tenant_id' => $tenant->id,
                'vehicle_id' => $vehicles[$i % count($vehicles)],
                'driver_id' => $drivers[$i % count($drivers)],
                'started_on' => today()->subDays(20 + $i * 2)->toDateString(),
                'status' => ['completed', 'completed', 'in_transit'][$i % 3],
                'route_note' => "Demo route {$i}",
                'distance_km' => 120 + $i * 15,
                'fuel_litres' => 20 + $i,
            ], 'transport_trip', "transport-trip-{$i}");
        }

        $lrSequence = $support->row('transport_lr_sequences', [
            'tenant_id' => $tenant->id,
            'fy' => '2026-27',
            'last' => 20,
        ], 'transport_lr_sequence', 'transport-lr-sequence', false);

        $consignor = $support->party('डेमो भाड़ा दाता', ['address' => 'Origin Unit, Demo Industrial Area, Pune - 411001']);
        $consignees = [];
        for ($i = 1; $i <= 5; $i++) {
            $consignees[] = $support->party("डेमो माल ग्राहक $i", [
                'address' => "Destination Unit $i, Demo Market, Nagpur - 440001",
            ]);
        }

        for ($i = 1; $i <= 20; $i++) {
            $type = ['paid', 'to_pay', 'to_be_billed'][$i % 3];
            $delivered = $i % 4 === 0 ? null : today()->subDays(5 + ($i % 20))->toDateString();
            $invoice = null;

            if ($type === 'paid') {
                $party = $consignees[$i % count($consignees)];
                $invoice = $support->invoice($party, [
                    ['description' => 'Freight charges', 'qty' => 1, 'rate' => '25000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
                ], [
                    'issue_date' => today()->subDays(5 + ($i % 20))->toDateString(),
                    'notes' => 'Demo transport freight invoice',
                ], "transport-invoice-{$i}");
            }

            $support->row('transport_lrs', [
                'tenant_id' => $tenant->id,
                'number' => sprintf('LR/2026-27/%04d', $i),
                'eway_bill_no' => $i % 5 === 0 ? 'EW'.str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT).'XYZ' : null,
                'pod_photo_path' => $i % 6 === 0 ? 'demo/pod-'.$i.'.pdf' : null,
                'lr_date' => today()->subDays(20 + $i * 2)->toDateString(),
                'trip_id' => $trips[$i % count($trips)],
                'consignor_party_id' => $consignor->id,
                'consignee_name' => "Consignee {$i}",
                'consignee_party_id' => $consignees[$i % count($consignees)]->id,
                'from_place' => 'Pune',
                'to_place' => ['Nagpur', 'Kolhapur', 'Satara'][$i % 3],
                'goods_desc' => 'Demo goods consignment',
                'packages' => 2 + ($i % 5),
                'weight_kg' => 500 + $i * 10,
                'freight_paise' => 2500000 + $i * 50000,
                'freight_type' => $type,
                'loading_paise' => 50000,
                'detention_paise' => $i % 7 === 0 ? 100000 : 0,
                'delivered_on' => $delivered,
                'invoice_id' => $invoice?->id,
            ], 'transport_lr', "transport-lr-{$i}");
        }

        foreach ([0, 1, 2, 3] as $i) {
            $payable = $support->payable($consignees[$i % count($consignees)], 50000 + $i * 10000, today()->addDays(10 + $i)->toDateString(), null, 'Demo transport expense', "transport-payable-{$i}");

            $support->row('transport_expenses', [
                'tenant_id' => $tenant->id,
                'trip_id' => $trips[$i],
                'kind' => ['diesel', 'toll', 'other', 'loading'][$i],
                'label' => 'Demo expense '.($i + 1),
                'amount_paise' => 150000 + $i * 20000,
                'spent_on' => today()->subDays(10 + $i)->toDateString(),
                'payable_id' => $payable->id,
            ], 'transport_expense', "transport-expense-{$i}");
        }

        foreach ([0, 1, 2] as $i) {
            $support->row('transport_vehicle_maintenance', [
                'tenant_id' => $tenant->id,
                'vehicle_id' => $vehicles[$i],
                'on_date' => today()->subDays(30 + $i * 10)->toDateString(),
                'kind' => ['service', 'tyre', 'repair'][$i],
                'label' => 'Demo maintenance '.($i + 1),
                'cost_paise' => 25000 + $i * 15000,
                'notes' => 'Demo vehicle maintenance',
            ], 'transport_maintenance', "transport-maintenance-{$i}");
        }
    }
}