<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Builder\Models\Budget;
use App\Builder\Models\Project;
use App\Builder\Models\Worker;
use App\Builder\Services\DailyReportService;
use App\Builder\Services\ExpenseService;
use App\Builder\Services\LabourService;
use App\Builder\Services\MilestoneService;
use App\Builder\Services\ProjectReportService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuilderModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $client;
    private Party $vendor;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Build Co', 'slug' => 'build-co', 'business_type' => 'builder']);
        app(TenantContext::class)->set($this->tenant);
        $this->client = Party::create(['name' => 'Client', 'phone' => '9822012345']);
        $this->vendor = Party::create(['name' => 'Cement Supplier', 'phone' => '9890098900']);
        $this->project = Project::create([
            'name' => 'House 1', 'client_party_id' => $this->client->id, 'contract_paise' => 100000000,
        ]);
    }

    public function test_expense_with_vendor_payable_and_paid_now(): void
    {
        $expense = app(ExpenseService::class)->record(
            $this->project, 'material', $this->vendor, 'Cement 50 bags', 50000,
            today()->toDateString(), 20000, 'upi',
        );
        $this->assertNotNull($expense->payable_id);
        $this->assertSame(5000000, $expense->payable->amount_paise);
        $this->assertSame(2000000, $expense->payable->fresh()->paid_paise);
        $this->assertSame(3000000, $expense->payable->duePaise());
        $this->assertFalse($expense->isPaid());
    }

    public function test_budget_vs_actual_and_margin(): void
    {
        Budget::create(['project_id' => $this->project->id, 'head' => 'material', 'budget_paise' => 60000000]);
        app(ExpenseService::class)->record($this->project, 'material', $this->vendor, 'Cement', 40000, today()->toDateString());

        $summary = app(ProjectReportService::class)->summary($this->project);
        $row = collect($summary['rows'])->firstWhere('head', 'material');
        $this->assertSame(60000000, $row['budget_paise']);
        $this->assertSame(4000000, $row['actual_paise']);
        $this->assertSame(56000000, $row['variance_paise']);
        $this->assertSame(96000000, $summary['margin_paise']); // 100,000,000 - 4,000,000
    }

    public function test_labour_attendance_wages_advance_and_payout(): void
    {
        $worker = Worker::create(['name' => 'Mason', 'phone' => '9890012345', 'default_rate_paise' => 80000]);
        $svc = app(LabourService::class);
        $svc->markAttendance($worker, $this->project, today()->toDateString(), 'day', 1);
        $svc->markAttendance($worker, $this->project, today()->addDay()->toDateString(), 'piece', 10, 5000);

        $sheet = $svc->weeklySheet($this->project, today()->toDateString(), today()->addDay()->toDateString());
        $this->assertSame(80000 + 50000, $sheet[$worker->id]['amount_paise']);
        $this->assertSame(130000, $svc->accruedInRange($worker, $this->project, today()->toDateString(), today()->addDay()->toDateString()));

        $svc->workerAdvance($worker, 500, 'cash', today()->toDateString());
        $svc->payoutWorker($worker, 800, 'upi', today()->addDays(2)->toDateString());
        $payable = \App\Models\Payable::where('payee_id', $worker->id)->orderByDesc('id')->first();
        $this->assertTrue($payable->isSettled());
    }

    public function test_milestone_invoice_and_stock_balance(): void
    {
        $milestone = $this->project->milestones()->create([
            'label' => 'Slab complete', 'amount_paise' => 25000000, 'due_on' => today()->addDays(5)->toDateString(),
        ]);
        $invoice = app(MilestoneService::class)->invoiceMilestone($milestone, today()->toDateString());
        $this->assertSame(25000000, $invoice->total_paise);
        $this->assertSame($this->client->id, $invoice->party_id);

        $this->project->stockEntries()->create(['item_name' => 'Cement', 'direction' => 'in', 'qty' => 100, 'unit' => 'bag', 'on_date' => today()->toDateString()]);
        $this->project->stockEntries()->create(['item_name' => 'Cement', 'direction' => 'out', 'qty' => 30, 'unit' => 'bag', 'on_date' => today()->toDateString()]);
        $balances = app(ProjectReportService::class)->stockBalances($this->project);
        $this->assertSame(70.0, $balances['Cement']);
    }

    public function test_daily_report_photo_private_and_download(): void
    {
        Storage::fake('local');
        $photo = UploadedFile::fake()->image('site.jpg');
        $report = app(DailyReportService::class)->store($this->project, today()->toDateString(), 'Slab casting done', [$photo]);
        $this->assertNotEmpty($report->photo_paths);
        $path = $report->photo_paths[0];
        $this->assertStringStartsWith('builder/reports/', $path);
        $this->assertTrue(Storage::disk('local')->exists($path));

        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000100', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('builder.files.show', $path))->assertOk();

        $other = Tenant::create(['name' => 'Other Builder', 'slug' => 'other-builder', 'business_type' => 'builder']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000101', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('builder.files.show', $path))->assertNotFound();
    }

    public function test_expense_bill_photo_stored(): void
    {
        Storage::fake('local');
        $photo = UploadedFile::fake()->image('bill.jpg');
        $expense = app(ExpenseService::class)->record(
            $this->project, 'material', $this->vendor, 'Steel', 10000,
            today()->toDateString(), 0, 'cash', $photo,
        );
        $this->assertStringStartsWith('builder/bills/', $expense->bill_photo_path);
        $this->assertTrue(Storage::disk('local')->exists($expense->bill_photo_path));
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000102', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('builder.projects.index'))->assertOk();
        $this->actingAs($owner)->get(route('builder.projects.show', $this->project))->assertOk();
        $this->actingAs($owner)->get(route('builder.workers.index'))->assertOk();
        $this->actingAs($owner)->get(route('builder.labour.attendance'))->assertOk();
        $this->actingAs($owner)->get(route('builder.labour.wages'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-builder', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000103', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('builder.projects.index'))->assertNotFound();
    }

    public function test_cross_tenant_project_404(): void
    {
        $other = Tenant::create(['name' => 'Other Builder 2', 'slug' => 'other-builder2', 'business_type' => 'builder']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000104', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('builder.projects.show', $this->project))->assertNotFound();
    }
}
