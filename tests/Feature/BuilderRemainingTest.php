<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Builder\Models\BoqItem;
use App\Builder\Models\Budget;
use App\Builder\Models\Milestone;
use App\Builder\Models\Project;
use App\Builder\Services\BoqService;
use App\Builder\Services\MilestoneService;
use App\Builder\Services\RunningBillService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuilderRemainingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Build Co', 'slug' => 'build-r', 'business_type' => 'builder']);
        app(TenantContext::class)->set($this->tenant);
        $client = Party::create(['name' => 'Client', 'phone' => '9822012345']);
        $this->project = Project::create(['name' => 'House', 'client_party_id' => $client->id, 'contract_paise' => 100000000]);
    }

    public function test_boq_totals_and_apply_to_budgets(): void
    {
        BoqItem::create(['project_id' => $this->project->id, 'description' => 'Cement', 'unit' => 'bag', 'qty' => 100, 'rate_paise' => 40000, 'head' => 'material']);
        BoqItem::create(['project_id' => $this->project->id, 'description' => 'Mason work', 'unit' => 'day', 'qty' => 10, 'rate_paise' => 80000, 'head' => 'labour']);

        $svc = app(BoqService::class);
        $this->assertSame(4800000, $svc->grandTotalPaise($this->project));
        $svc->applyToBudgets($this->project);
        $this->assertSame(4000000, (int) Budget::where('head', 'material')->value('budget_paise'));
        $this->assertSame(800000, (int) Budget::where('head', 'labour')->value('budget_paise'));
    }

    public function test_running_bill_progress_invoice_and_tds(): void
    {
        $milestone = Milestone::create([
            'project_id' => $this->project->id, 'label' => 'Slab',
            'amount_paise' => 10000000, 'tds_pct' => 2, 'tds_paise' => 0,
        ]);
        $svc = app(RunningBillService::class);
        $bill = $svc->record($milestone, today()->toDateString(), 40, 25000);
        $this->assertSame(25.0, $svc->progressPct($milestone));

        $invoice = $svc->invoiceEntry($bill, today()->toDateString());
        $this->assertSame(2500000, $invoice->total_paise);
        $this->assertSame(50000, $milestone->fresh()->tds_paise); // 2% of ₹25,000

        $this->expectException(\InvalidArgumentException::class);
        $svc->record($milestone, today()->toDateString(), 100, 80000); // would exceed milestone
    }

    public function test_milestone_invoice_records_tds(): void
    {
        $milestone = Milestone::create([
            'project_id' => $this->project->id, 'label' => 'Foundation',
            'amount_paise' => 20000000, 'tds_pct' => 1, 'tds_paise' => 0,
        ]);
        app(MilestoneService::class)->invoiceMilestone($milestone, today()->toDateString());
        $this->assertSame(200000, $milestone->fresh()->tds_paise); // 1% of ₹2,00,000
    }

    public function test_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000002200', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('builder.projects.show', $this->project))->assertOk();
    }
}
