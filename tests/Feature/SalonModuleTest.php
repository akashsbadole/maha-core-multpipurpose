<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payable;
use App\Models\Tenant;
use App\Models\User;
use App\Salon\Models\JobCard;
use App\Salon\Models\SalonService;
use App\Salon\Models\Staff;
use App\Salon\Services\AppointmentService;
use App\Salon\Services\CommissionService;
use App\Salon\Services\JobCardService;
use App\Salon\Services\LoyaltyService;
use App\Salon\Services\SettingsService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalonModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $party;
    private Staff $staff;
    private SalonService $haircut;
    private SalonService $color;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Style Salon', 'slug' => 'style-salon', 'business_type' => 'salon']);
        app(TenantContext::class)->set($this->tenant);
        $this->party = Party::create(['name' => 'Regular', 'phone' => '9822012345']);
        $this->staff = Staff::create(['name' => 'Kiran', 'phone' => '9890012345', 'commission_pct' => 10]);
        $this->haircut = SalonService::create(['name' => 'Haircut', 'duration_minutes' => 30, 'price_paise' => 50000, 'gst_rate' => 0, 'active' => true]);
        $this->color = SalonService::create(['name' => 'Colour', 'duration_minutes' => 60, 'price_paise' => 200000, 'gst_rate' => 0, 'active' => true]);
    }

    public function test_booking_ends_at_and_queue_seq(): void
    {
        $svc = app(AppointmentService::class);
        $a = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 10:00:00', [$this->haircut->id, $this->color->id]);
        $this->assertSame('11:30', $a->ends_at->format('H:i'));
        $this->assertSame(1, $a->queue_seq);
        $b = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 12:00:00', [$this->haircut->id], true);
        $this->assertSame(2, $b->queue_seq);
        $this->assertSame('waiting', $b->status);
    }

    public function test_complete_splits_cash_and_upi(): void
    {
        $svc = app(AppointmentService::class);
        $a = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 10:00:00', [$this->haircut->id]);
        $done = $svc->complete($a->id, 200, 300, 0);
        $this->assertSame('done', $done->status);
        $inv = Invoice::first();
        $this->assertSame('paid', $inv->status);
        $allocations = \App\Models\PaymentAllocation::where('invoice_id', $inv->id)->with('payment')->get();
        $this->assertCount(2, $allocations);
        $methods = $allocations->pluck('payment.method')->all();
        sort($methods);
        $this->assertSame(['cash', 'upi'], $methods);
    }

    public function test_prepaid_package_redemption_excludes_from_invoice_and_decrements(): void
    {
        $svc = app(AppointmentService::class);
        $package = $svc->sellPackage($this->party->id, 'Haircut x5', 5, 2000, 2000, 'upi');
        $this->assertSame(200000, $package->price_paise);

        $a = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 10:00:00', [$this->haircut->id]);
        $svc->redeemPackage($a->id, $package->id, $this->haircut->id);
        $before = Invoice::count();
        $svc->complete($a->id, 500, 0, 0);
        $this->assertSame($before + 1, Invoice::count()); // billable haircut line still invoiced
        $this->assertSame(1, $package->fresh()->sessions_used);
    }

    public function test_prepaid_only_appointment_creates_no_invoice(): void
    {
        $svc = app(AppointmentService::class);
        $package = $svc->sellPackage($this->party->id, 'Colour x2', 2, 3000, 3000, 'cash');
        // book with a service then remove billable expectation by redeeming package on a fresh appointment with service line prepaid only:
        $a = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 10:00:00', [$this->color->id]);
        // turn the booked line into prepaid by deleting it and redeeming
        $a->lines()->delete();
        $svc->redeemPackage($a->id, $package->id, $this->color->id);
        $countBefore = Invoice::count();
        $svc->complete($a->id, 0, 0, 0);
        $this->assertSame($countBefore, Invoice::count());
        $this->assertSame(1, $package->fresh()->sessions_used);
    }

    public function test_loyalty_earn_and_redeem(): void
    {
        $svc = app(AppointmentService::class);
        app(SettingsService::class)->update(1, 100); // 1 pt per ₹1, ₹1 per point
        $a = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 10:00:00', [$this->haircut->id]);
        $svc->complete($a->id, 500, 0, 0);
        $this->assertSame(500, app(LoyaltyService::class)->availableFor($this->party));

        $b = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 12:00:00', [$this->haircut->id]);
        $svc->complete($b->id, 400, 0, 100); // redeem 100 pts = ₹100 off ₹500 bill, pay 400
        $inv = Invoice::orderByDesc('id')->first();
        $this->assertSame(40000, $inv->total_paise);
        $this->assertSame('paid', $inv->fresh()->status);
        // Earned 500 + 400 = 900 points in total, redeemed 100 => 800 available.
        $this->assertSame(800, app(LoyaltyService::class)->availableFor($this->party));
    }

    public function test_commission_report_and_payout(): void
    {
        $svc = app(AppointmentService::class);
        $a = $svc->book($this->party->id, $this->staff->id, today()->toDateString() . ' 10:00:00', [$this->haircut->id, $this->color->id]);
        $svc->complete($a->id, 2500, 0, 0);

        $report = app(CommissionService::class)->report(today()->toDateString(), today()->toDateString());
        $this->assertSame(25000, $report[$this->staff->id]['commission_paise']); // 10% of 250000

        app(CommissionService::class)->payout($this->staff, 250, 'cash');
        $payable = Payable::where('payee_id', $this->staff->id)->first();
        $this->assertTrue($payable->isSettled());
    }

    public function test_jobcard_uncollected_and_deliver(): void
    {
        $svc = app(JobCardService::class);
        $job = JobCard::create([
            'party_id' => $this->party->id, 'item_desc' => 'Watch repair',
            'received_on' => today()->subDays(3)->toDateString(), 'estimate_paise' => 80000, 'status' => 'received',
        ]);
        $svc->approve($job);
        $svc->markReady($job);
        $this->assertSame(1, $svc->uncollected()->count());

        $delivered = $svc->deliver($job, 900, 900, 'upi');
        $this->assertSame('delivered', $delivered->status);
        $this->assertSame(90000, $delivered->invoice->total_paise);
        $this->assertSame(0, $svc->uncollected()->count());
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000060', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('salon.board'))->assertOk();
        $this->actingAs($owner)->get(route('salon.services.index'))->assertOk();
        $this->actingAs($owner)->get(route('salon.customers.index'))->assertOk();
        $this->actingAs($owner)->get(route('salon.customers.show', $this->party))->assertOk();
        $this->actingAs($owner)->get(route('salon.commission.index'))->assertOk();
        $this->actingAs($owner)->get(route('salon.jobcards.index'))->assertOk();
        $this->actingAs($owner)->get(route('salon.packages.index'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-s', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000061', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('salon.board'))->assertNotFound();
    }

    public function test_cross_tenant_customer_404(): void
    {
        $other = Tenant::create(['name' => 'Other Salon', 'slug' => 'other-salon', 'business_type' => 'salon']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000062', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('salon.customers.show', $this->party))->assertNotFound();
    }
}
