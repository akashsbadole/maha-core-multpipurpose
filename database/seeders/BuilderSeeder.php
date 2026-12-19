<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Builder projects, budgets, workers, expenses, attendance, stock, milestones, reports and bills. */
class BuilderSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for builder seeding.');
        $support = app(DemoSeederSupport::class);

        $client = $support->party('डेमो बिल्डर क्लाइंट', ['address' => 'Client House, Demo Nagar, Pune - 411001']);
        $projects = [];
        foreach ([['Demo Villa', 2500000000], ['Demo Office', 4000000000], ['Demo Apartment Block', 8000000000]] as $i => $def) {
            $projects[] = $support->row('builder_projects', [
                'tenant_id' => $tenant->id,
                'name' => $def[0],
                'client_party_id' => $client->id,
                'contract_paise' => $def[1],
            ], 'builder_project', "builder-project-{$i}");
        }

        $heads = ['material', 'labour', 'subcontractor', 'machinery'];
        foreach ($projects as $projectId) {
            foreach ($heads as $h => $head) {
                $support->row('builder_budgets', [
                    'tenant_id' => $tenant->id,
                    'project_id' => $projectId,
                    'head' => $head,
                    'budget_paise' => 50000000 + ($h * 10000000) + ($projectId % 3 * 5000000),
                ], 'builder_budget', "builder-budget-{$projectId}-{$head}");
            }
        }

        $workers = [];
        foreach (['र. ढाबा', 'स. गडे', 'व. जोळे', 'त. कुलकर्णी', 'म. बोरे', 'अ. शेवडे'] as $i => $name) {
            $workers[] = $support->row('builder_workers', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'phone' => '9880030'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'default_rate_paise' => 120000 + $i * 25000,
            ], 'builder_worker', "builder-worker-{$i}");
        }

        $vendor = $support->party('डेमो सप्लायर', ['address' => 'Supplier Unit, Demo Industrial Area, Pune - 411001']);

        foreach ([0, 1, 2, 3] as $i) {
            $payable = $support->payable($vendor, 2500000 + $i * 500000, today()->addDays(15 + $i)->toDateString(), null, 'Demo builder material bill', "builder-payable-{$i}");

            $support->row('builder_expenses', [
                'tenant_id' => $tenant->id,
                'project_id' => $projects[$i % count($projects)],
                'head' => $heads[$i % 4],
                'vendor_party_id' => $vendor->id,
                'label' => 'Demo material expense '.($i + 1),
                'amount_paise' => 2500000 + $i * 500000,
                'spent_on' => today()->subDays(20 - $i)->toDateString(),
                'payable_id' => $payable->id,
            ], 'builder_expense', "builder-expense-{$i}");
        }

        $attendanceIndex = 0;
        for ($i = 0; $i < 12; $i++) {
            $support->row('builder_attendance', [
                'tenant_id' => $tenant->id,
                'worker_id' => $workers[$i % count($workers)],
                'project_id' => $projects[$i % count($projects)],
                'on_date' => today()->subDays(15 - ($i % 15))->toDateString(),
                'kind' => $i % 5 === 0 ? 'piece' : 'day',
                'qty' => $i % 5 === 0 ? 12 : 1,
                'rate_paise' => 120000 + ($i % 6) * 25000,
            ], 'builder_attendance', "builder-attendance-{$i}");
            $attendanceIndex++;
        }

        foreach ([['cement', 'in', 50, 'bag'], ['steel', 'in', 2000, 'kg'], ['cement', 'out', 10, 'bag'], ['sand', 'in', 40, 'ton']] as $i => $def) {
            $support->row('builder_stock_entries', [
                'tenant_id' => $tenant->id,
                'project_id' => $projects[$i % count($projects)],
                'item_name' => $def[0],
                'direction' => $def[1],
                'qty' => $def[2],
                'unit' => $def[3],
                'on_date' => today()->subDays(10 - ($i % 10))->toDateString(),
                'note' => 'Demo site stock movement',
            ], 'builder_stock', "builder-stock-{$i}");
        }

        $milestoneIndexes = [];
        foreach ($projects as $projectId) {
            foreach (['Foundation', 'Flooring', 'Plumbing', 'Finishing'] as $m => $label) {
                $invoice = null;
                if ($m % 2 === 0) {
                    $invoice = $support->invoice($client, [
                        ['description' => "Milestone {$label}", 'qty' => 1, 'rate' => '2000000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
                    ], [
                        'issue_date' => today()->subDays(30)->toDateString(),
                        'notes' => 'Demo builder milestone invoice',
                    ], "builder-milestone-invoice-{$projectId}-{$m}");
                }

                $milestoneIndexes[] = $support->row('builder_milestones', [
                    'tenant_id' => $tenant->id,
                    'project_id' => $projectId,
                    'label' => $label,
                    'amount_paise' => 2000000 + ($m * 500000),
                    'tds_pct' => 2,
                    'tds_paise' => 40000,
                    'gst_rate' => 18,
                    'due_on' => today()->addDays(30)->toDateString(),
                    'invoice_id' => $invoice?->id,
                ], 'builder_milestone', "builder-milestone-{$projectId}-{$m}");
            }
        }

        foreach ([0, 1, 2] as $i) {
            $support->row('builder_reports', [
                'tenant_id' => $tenant->id,
                'project_id' => $projects[$i % count($projects)],
                'on_date' => today()->subDays(5 - $i)->toDateString(),
                'notes' => 'Demo site progress report.',
                'photo_paths' => json_encode(['demo/photo-'.$i.'.jpg']),
            ], 'builder_report', "builder-report-{$i}");
        }

        foreach ($projects as $projectId) {
            for ($i = 0; $i < 2; $i++) {
                $support->row('builder_boq_items', [
                    'tenant_id' => $tenant->id,
                    'project_id' => $projectId,
                    'description' => 'Demo BOQ item '.($i + 1),
                    'unit' => 'sqft',
                    'qty' => 100 + $i * 20,
                    'rate_paise' => 150000,
                    'head' => $heads[$i % 4],
                ], 'builder_boq', "builder-boq-{$projectId}-{$i}");
            }
        }

        foreach (array_slice($milestoneIndexes, 0, 4) as $i => $milestoneId) {
            $invoice = $support->invoice($client, [
                ['description' => 'Running bill', 'qty' => 1, 'rate' => '1000000', 'gst_rate' => '18', 'hsn_sac_code' => '9984'],
            ], [
                'issue_date' => today()->subDays(10)->toDateString(),
                'notes' => 'Demo builder running bill',
            ], "builder-running-invoice-{$i}");

            $support->row('builder_running_bills', [
                'tenant_id' => $tenant->id,
                'milestone_id' => $milestoneId,
                'on_date' => today()->subDays(5)->toDateString(),
                'qty_done' => 100 + $i * 10,
                'amount_paise' => 1000000 + $i * 200000,
                'gst_rate' => 18,
                'notes' => 'Demo running bill',
                'invoice_id' => $invoice->id,
            ], 'builder_running_bill', "builder-running-bill-{$i}");
        }
    }
}