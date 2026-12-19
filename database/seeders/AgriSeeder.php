<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Agri seasons, farmer profiles, products, credit sales, purchases, targets and advisories. */
class AgriSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for agri seeding.');
        $support = app(DemoSeederSupport::class);

        $seasons = [];
        foreach ([['Kharif', '2026', today()->subDays(180), today()->addDays(30)], ['Rabi', '2026-27', today()->subDays(30), today()->addDays(120)], ['Summer', '2027', today()->addDays(90), today()->addDays(180)]] as $i => $def) {
            $seasons[] = $support->row('agri_seasons', [
                'tenant_id' => $tenant->id,
                'name' => $def[0],
                'year_label' => $def[1],
                'starts_on' => $def[2]->toDateString(),
                'ends_on' => $def[3]->toDateString(),
            ], 'agri_season', "agri-season-{$i}");
        }

        $farmers = [];
        $farmerParties = [];
        for ($i = 1; $i <= 12; $i++) {
            $party = $support->party("किसान $i", [
                'address' => "Village Demo ".($i % 4).", Taluka Karad, Pune - 412201",
                'phone' => '9880000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
            $farmerParties[] = $party->id;
            $farmers[] = $support->row('agri_profiles', [
                'tenant_id' => $tenant->id,
                'party_id' => $party->id,
                'village' => "Demo Village ".($i % 5),
                'taluka' => 'Karad',
                'acres' => 1 + ($i % 10) * 1.5,
                'crops' => ['ज्वार, कपास', 'गेहूं, सरसों'][$i % 2],
                'guarantor_name' => "ग्यारेंटर $i",
                'guarantor_phone' => '9880090'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ], 'agri_profile', "agri-profile-{$i}");
        }

        $products = [];
        foreach ([
            ['बीज - ज्वार', 'seed', 'B001', today()->addDays(180), 120000, 250],
            ['उर्वरक - डीएनए', 'fertiliser', 'B002', today()->addDays(300), 85000, 120],
            ['कीटनाशक - इमाज़ाईन', 'pesticide', 'B003', today()->addDays(120), 240000, 60],
            ['कीप - हल', 'equipment', 'B004', null, 1500000, 5],
            ['स्प्रेयर', 'equipment', 'B005', null, 2200000, 8],
        ] as $i => $def) {
            $products[] = $support->row('agri_products', [
                'tenant_id' => $tenant->id,
                'name' => $def[0],
                'category' => $def[1],
                'batch_no' => $def[2],
                'expiry_on' => $def[3]?->toDateString(),
                'gst_rate' => $i < 3 ? 18 : 0,
                'rate_paise' => $def[4],
                'qty_in_stock' => $def[5],
                'active' => true,
            ], 'agri_product', "agri-product-{$i}");
        }

        $company = $support->party('अगरी कंपनी (डेमो)', ['address' => 'Company Unit, Demo Industrial Area, Pune - 411001']);

        // Credit sales: invoices linked to seasons and recovery terms.
        foreach ([0, 1, 2] as $i) {
            $party = \App\Models\Party::find($farmerParties[$i * 2] ?? $farmerParties[0]);
            if ($party === null) {
                continue;
            }
            $invoice = $support->invoice($party, [
                ['description' => 'Agri credit sale - fertilizer', 'qty' => 10, 'rate' => '24000', 'gst_rate' => '18', 'hsn_sac_code' => '9999'],
            ], [
                'issue_date' => today()->subDays(30 + $i * 10)->toDateString(),
                'due_date' => today()->addDays(30)->toDateString(),
                'notes' => 'Demo agri credit sale',
            ], "agri-credit-invoice-{$i}");

            $support->row('agri_credit_sales', [
                'tenant_id' => $tenant->id,
                'invoice_id' => $invoice->id,
                'season_id' => $seasons[$i % count($seasons)],
                'expected_recovery_on' => today()->addDays(30 + $i * 15)->toDateString(),
                'discount_pct' => 2,
                'discount_until_on' => today()->addDays(15)->toDateString(),
                'promised_on' => today()->addDays(45 + $i * 10)->toDateString(),
            ], 'agri_credit_sale', "agri-credit-sale-{$i}");
        }

        // Purchases with payables.
        foreach ([0, 1] as $i) {
            $productId = $products[$i];
            if ($productId === null) {
                continue;
            }
            $payable = $support->payable($company, 500000 + $i * 100000, today()->addDays(15)->toDateString(), null, 'Demo agri purchase', "agri-payable-{$i}");

            $support->row('agri_purchases', [
                'tenant_id' => $tenant->id,
                'company_party_id' => $company->id,
                'product_id' => $productId,
                'qty' => 20 + $i * 5,
                'rate_paise' => 180000 + $i * 20000,
                'company_invoice_no' => 'AGRI-PURCH-'.($i + 1),
                'received_on' => today()->subDays(10 + $i * 5)->toDateString(),
                'payable_id' => $payable->id,
            ], 'agri_purchase', "agri-purchase-{$i}");
        }

        foreach ([['Material', 400000000], ['Labour', 250000000], ['Subcontractor', 150000000]] as $i => $def) {
            $support->row('agri_targets', [
                'tenant_id' => $tenant->id,
                'company_party_id' => $company->id,
                'season_id' => $seasons[$i % count($seasons)],
                'category' => $def[0],
                'target_qty' => 1000 + $i * 500,
                'target_amount_paise' => $def[1],
                'scheme_notes' => 'Demo scheme target',
            ], 'agri_target', "agri-target-{$i}");
        }

        foreach ([0, 1, 2] as $i) {
            $support->row('agri_advisories', [
                'tenant_id' => $tenant->id,
                'title' => 'Demo advisory '.($i + 1),
                'body' => 'Demo agronomy advice for the season.',
                'on_date' => today()->subDays($i * 3)->toDateString(),
                'village' => 'Demo Village '.($i % 3),
            ], 'agri_advisory', "agri-advisory-{$i}");
        }
    }
}