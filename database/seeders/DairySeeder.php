<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Dairy farmers, rate charts/lines, collections, cycles, commodities, slips and share ledger. */
class DairySeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for dairy seeding.');
        $support = app(DemoSeederSupport::class);

        $farmers = [];
        $farmerParties = [];
        for ($i = 1; $i <= 8; $i++) {
            $party = $support->party("दूधारी $i", [
                'address' => "Village Dairy ".($i % 3).", Taluka Karad, Pune - 412201",
                'phone' => '9880010'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
            $farmers[] = $support->row('dairy_farmers', [
                'tenant_id' => $tenant->id,
                'party_id' => $party->id,
                'code' => 'F'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'village' => "Dairy Village ".($i % 4),
            ], 'dairy_farmer', "dairy-farmer-{$i}");
            $farmerParties[] = $party->id;
        }

        $chart1 = $support->row('dairy_rate_charts', [
            'tenant_id' => $tenant->id,
            'label' => 'Standard fat/SNF rate',
            'effective_from' => today()->subDays(120)->toDateString(),
        ], 'dairy_rate_chart', 'dairy-chart-1');

        $chart2 = $support->row('dairy_rate_charts', [
            'tenant_id' => $tenant->id,
            'label' => 'Winter quality rate',
            'effective_from' => today()->subDays(30)->toDateString(),
        ], 'dairy_rate_chart', 'dairy-chart-2');

        $lineDefs = [
            ['chart' => $chart1, 'fatMin' => 4.0, 'fatMax' => 6.0, 'snfMin' => 8.0, 'snfMax' => 12.0, 'rate' => 62000],
            ['chart' => $chart1, 'fatMin' => 6.0, 'fatMax' => 99, 'snfMin' => 12.0, 'snfMax' => 99, 'rate' => 68000],
            ['chart' => $chart2, 'fatMin' => 4.0, 'fatMax' => 6.0, 'snfMin' => 8.0, 'snfMax' => 12.0, 'rate' => 64000],
            ['chart' => $chart2, 'fatMin' => 6.0, 'fatMax' => 99, 'snfMin' => 12.0, 'snfMax' => 99, 'rate' => 70000],
        ];

        foreach ($lineDefs as $i => $def) {
            $support->row('dairy_rate_lines', [
                'tenant_id' => $tenant->id,
                'chart_id' => $def['chart'],
                'fat_min' => $def['fatMin'],
                'fat_max' => $def['fatMax'],
                'snf_min' => $def['snfMin'],
                'snf_max' => $def['snfMax'],
                'rate_paise_per_litre' => $def['rate'],
            ], 'dairy_rate_line', "dairy-rate-line-{$i}");
        }

        $commodities = [];
        foreach (['Cow milk', 'Buffalo milk', 'Toned milk'] as $i => $name) {
            $commodities[] = $support->row('dairy_commodities', [
                'tenant_id' => $tenant->id,
                'name' => $name,
            ], 'dairy_commodity', "dairy-commodity-{$i}");
        }

        foreach ([0, 1] as $i) {
            foreach ($commodities as $j => $commodityId) {
                $support->row('dairy_rates', [
                    'tenant_id' => $tenant->id,
                    'on_date' => today()->subDays(20 + $i * 10)->toDateString(),
                    'commodity_id' => $commodityId,
                    'rate_paise_per_kg' => 52000 + $i * 3000 + $j * 1500,
                    'hamali_paise_per_kg' => 800,
                    'commission_pct' => 2,
                ], 'dairy_rate', "dairy-rate-{$i}-{$j}");
            }
        }

        $collectionIndex = 0;
        foreach ([0, 1, 2, 3] as $f) {
            foreach ([0, 1] as $session) {
                $date = today()->subDays(3 + ($collectionIndex % 8))->toDateString();
                $support->row('dairy_collections', [
                    'tenant_id' => $tenant->id,
                    'farmer_party_id' => $farmerParties[$f],
                    'on_date' => $date,
                    'session' => $session === 0 ? 'morning' : 'evening',
                    'litres' => 20 + ($collectionIndex % 30),
                    'fat_pct' => 4.5 + ($collectionIndex % 10) / 10,
                    'snf_pct' => 8.0 + ($collectionIndex % 8) / 10,
                    'rate_paise_per_litre' => 62000 + ($collectionIndex % 4) * 1000,
                    'amount_paise' => (20 + ($collectionIndex % 30)) * (62000 + ($collectionIndex % 4) * 1000),
                ], 'dairy_collection', "dairy-collection-{$collectionIndex}");
                $collectionIndex++;
            }
        }

        $cycle1 = $support->row('dairy_cycles', [
            'tenant_id' => $tenant->id,
            'farmer_party_id' => $farmerParties[0],
            'from_on' => today()->subDays(20)->toDateString(),
            'to_on' => today()->subDays(10)->toDateString(),
            'gross_paise' => 5000000,
            'net_payable_paise' => 4500000,
            'bonus_pct' => 2,
            'bonus_paise' => 100000,
        ], 'dairy_cycle', 'dairy-cycle-1');

        $support->row('dairy_deductions', [
            'tenant_id' => $tenant->id,
            'cycle_id' => $cycle1,
            'kind' => 'feed',
            'label' => 'Feed advance',
            'amount_paise' => 300000,
        ], 'dairy_deduction', 'dairy-deduction-1');

        $support->row('dairy_deductions', [
            'tenant_id' => $tenant->id,
            'cycle_id' => $cycle1,
            'kind' => 'vet',
            'label' => 'Veterinary visit',
            'amount_paise' => 100000,
        ], 'dairy_deduction', 'dairy-deduction-2');

        $cycle2 = $support->row('dairy_cycles', [
            'tenant_id' => $tenant->id,
            'farmer_party_id' => $farmerParties[1],
            'from_on' => today()->subDays(10)->toDateString(),
            'to_on' => today()->toDateString(),
            'gross_paise' => 3000000,
            'net_payable_paise' => 2800000,
            'bonus_pct' => 1,
            'bonus_paise' => 30000,
        ], 'dairy_cycle', 'dairy-cycle-2');

        $support->row('dairy_deductions', [
            'tenant_id' => $tenant->id,
            'cycle_id' => $cycle2,
            'kind' => 'advance',
            'label' => 'Equipment advance',
            'amount_paise' => 200000,
        ], 'dairy_deduction', 'dairy-deduction-3');

        $slipDefs = [
            ['farmer' => $farmerParties[0], 'buyer' => null, 'commodity' => $commodities[0], 'date' => today()->subDays(5), 'gross' => 120.5, 'tare' => 1.2, 'net' => 119.3, 'rate' => 54000, 'amount' => 6442200, 'hamali' => 100000, 'commission' => 128844],
            ['farmer' => $farmerParties[1], 'buyer' => $support->party('दूध खरीदार डेमो', ['address' => 'Buyer Unit, Demo Market, Pune - 411001'])->id, 'commodity' => $commodities[1], 'date' => today()->subDays(4), 'gross' => 80.0, 'tare' => 0.8, 'net' => 79.2, 'rate' => 56000, 'amount' => 4435200, 'hamali' => 70000, 'commission' => 88704],
            ['farmer' => $farmerParties[2], 'buyer' => null, 'commodity' => $commodities[2], 'date' => today()->subDays(3), 'gross' => 60.0, 'tare' => 0.5, 'net' => 59.5, 'rate' => 50000, 'amount' => 2975000, 'hamali' => 50000, 'commission' => 59500],
        ];

        foreach ($slipDefs as $i => $def) {
            $invoice = null;
            if ($def['buyer'] !== null) {
                $invoice = $support->invoice(\App\Models\Party::find($def['buyer']), [
                    ['description' => 'Dairy produce purchase', 'qty' => '79.2', 'rate' => '56000', 'gst_rate' => '0'],
                ], [
                    'issue_date' => $def['date'],
                    'notes' => 'Demo dairy produce invoice',
                ], "dairy-slip-invoice-{$i}");
            }

            $support->row('dairy_slips', [
                'tenant_id' => $tenant->id,
                'farmer_party_id' => $def['farmer'],
                'buyer_party_id' => $def['buyer'],
                'commodity_id' => $def['commodity'],
                'on_date' => $def['date']->toDateString(),
                'gross_kg' => $def['gross'],
                'tare_kg' => $def['tare'],
                'net_kg' => $def['net'],
                'rate_paise_per_kg' => $def['rate'],
                'amount_paise' => $def['amount'],
                'hamali_paise' => $def['hamali'],
                'commission_paise' => $def['commission'],
                'invoice_id' => $invoice?->id,
            ], 'dairy_slip', "dairy-slip-{$i}");
        }

        foreach ([['buy', 500000, today()->subDays(15), 'Share capital'], ['dividend', 100000, today()->subDays(5), 'Season dividend'], ['withdraw', 200000, today()->subDays(2), 'Farmer withdrawal']] as $i => $def) {
            $support->row('dairy_share_ledger', [
                'tenant_id' => $tenant->id,
                'farmer_party_id' => $farmerParties[$i % count($farmerParties)],
                'kind' => $def[0],
                'amount_paise' => $def[1],
                'on_date' => $def[2]->toDateString(),
                'note' => $def[3],
            ], 'dairy_share_ledger', "dairy-share-{$i}");
        }
    }
}