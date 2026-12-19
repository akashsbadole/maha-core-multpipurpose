<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Society flats, charge heads, maintenance bills, complaints and notices. */
class SocietySeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for society seeding.');
        $support = app(DemoSeederSupport::class);

        $heads = [
            ['name' => 'सामान्य रखरखाव', 'calc' => 'fixed', 'amount' => 180000, 'gst' => 12],
            ['name' => 'जीवनशैली कटौती', 'calc' => 'fixed', 'amount' => 25000, 'gst' => 12],
            ['name' => 'सीढ़ी/पाइप सेवा', 'calc' => 'per_sqft', 'amount' => 1200, 'gst' => 12],
            ['name' => 'पानी/बिजली साझा', 'calc' => 'fixed', 'amount' => 40000, 'gst' => 5],
        ];

        foreach ($heads as $i => $head) {
            $support->row('charge_heads', [
                'tenant_id' => $tenant->id,
                'name' => $head['name'],
                'calc_type' => $head['calc'],
                'amount_paise' => $head['amount'],
                'gst_rate' => $head['gst'],
                'active' => true,
            ], 'charge_head', "society-head-{$i}");
        }

        $wingNames = ['A', 'B', 'C'];
        $flatNumbers = range(1, 6);
        $index = 0;
        $flats = [];

        foreach ($wingNames as $w => $wing) {
            foreach ($flatNumbers as $number) {
                $index++;
                $occupancy = match (true) {
                    $index % 9 === 0 => 'vacant',
                    $index % 3 === 0 => 'tenant',
                    default => 'owner',
                };
                $party = $support->party('सोसाइटी मालकिन '.$index, [
                    'address' => "Wing $wing, Flat $number, Demo Society, Pune - 411001",
                    'opening_balance_paise' => $occupancy === 'vacant' ? 0 : 25000,
                ]);
                $flats[] = $support->row('flats', [
                    'tenant_id' => $tenant->id,
                    'wing' => $wing,
                    'number' => (string) $number,
                    'area_sqft' => $index % 7 === 0 ? null : 850 + ($index % 5) * 40,
                    'party_id' => $occupancy === 'vacant' ? null : $party->id,
                    'occupancy' => $occupancy,
                ], 'flat', "society-flat-{$index}");
            }
        }

        $periods = [today()->subMonths(1)->format('Y-m'), today()->format('Y-m')];
        foreach ($periods as $i => $period) {
            $support->row('bill_runs', [
                'tenant_id' => $tenant->id,
                'period' => $period,
                'created_count' => $i === 0 ? count($flats) : 8,
                'skipped_count' => $i === 0 ? 0 : 2,
                'total_paise' => $i === 0 ? 240000000 : 6500000,
            ], 'bill_run', "society-run-{$i}");
        }

        $invoiceIndex = 0;
        foreach (array_slice($flats, 0, 8) as $flatId) {
            $flat = DB::table('flats')->where('id', $flatId)->first();
            if ($flat === null || $flat->party_id === null) {
                continue;
            }
            $party = \App\Models\Party::find($flat->party_id);
            if ($party === null) {
                continue;
            }

            $area = (float) ($flat->area_sqft ?? 900);
            $lines = [
                ['description' => 'सामान्य रखरखाव', 'qty' => 1, 'rate' => '1800', 'gst_rate' => '12', 'hsn_sac_code' => '9951'],
                ['description' => 'सीढ़ी/पाइप सेवा', 'qty' => number_format($area * 0.12, 2, '.', ''), 'rate' => '12', 'gst_rate' => '12', 'hsn_sac_code' => '9951'],
            ];

            $invoice = $support->invoice($party, $lines, [
                'issue_date' => today()->subDays(20)->toDateString(),
                'due_date' => today()->addDays(10)->toDateString(),
                'notes' => 'Demo maintenance bill '.$flat->number,
            ], "society-invoice-{$invoiceIndex}");

            $support->row('maintenance_bills', [
                'tenant_id' => $tenant->id,
                'bill_run_id' => DB::table('bill_runs')->where('tenant_id', $tenant->id)->orderBy('id')->skip($i % 2)->first()->id,
                'flat_id' => $flatId,
                'invoice_id' => $invoice->id,
                'period' => today()->subMonths(1)->format('Y-m'),
            ], 'maintenance_bill', "society-mb-{$invoiceIndex}");

            $invoiceIndex++;
        }

        $complaints = [
            ['flat' => $flats[0], 'category' => 'plumbing', 'title' => 'उपकरण की पाइप लीक', 'status' => 'open', 'resolution' => null],
            ['flat' => $flats[2], 'category' => 'electrical', 'title' => 'मेटल का बिजली स्विच', 'status' => 'in_progress', 'resolution' => null],
            ['flat' => $flats[4], 'category' => 'water', 'title' => 'वर्ज़न का पानी कम आ रहा है', 'status' => 'resolved', 'resolution' => 'टैंक साफ़ किया गया; 2 दिन में ठीक हो गया.'],
            ['flat' => null, 'category' => 'common', 'title' => 'एम्पलॉयी पार्किंग की साइट', 'status' => 'open', 'resolution' => null],
        ];

        foreach ($complaints as $i => $complaint) {
            $support->row('complaints', [
                'tenant_id' => $tenant->id,
                'flat_id' => $complaint['flat'] === null ? null : DB::table('flats')->where('id', $complaint['flat'])->value('id'),
                'category' => $complaint['category'],
                'title' => $complaint['title'],
                'description' => 'Demo complaint '.$i,
                'status' => $complaint['status'],
                'resolution_note' => $complaint['resolution'],
                'resolved_at' => $complaint['status'] === 'resolved' ? now()->subDays(3)->toDateTimeString() : null,
            ], 'complaint', "society-complaint-{$i}");
        }

        $support->row('notices', [
            'tenant_id' => $tenant->id,
            'title' => 'प्रणाली अपडेट आज शाम 7 बजे',
            'body' => 'सामान्य रखरखाव के लिए सिस्टम सेवा होगी; ग्राहक डेटा सुरक्षित रहेगा.',
            'posted_on' => today()->subDays(1)->toDateString(),
            'pinned' => true,
        ], 'notice', 'society-notice-pinned');

        $support->row('notices', [
            'tenant_id' => $tenant->id,
            'title' => 'पद्धति मासिक बिल जून में जारी',
            'body' => 'मासिक बिल 5 तारीख को जारी किए जाएंगे.',
            'posted_on' => today()->subDays(6)->toDateString(),
            'pinned' => false,
        ], 'notice', 'society-notice-normal');
    }
}