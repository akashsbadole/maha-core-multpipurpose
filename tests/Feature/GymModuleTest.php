<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Gym\Models\Plan;
use App\Gym\Services\MembershipService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GymModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $member;
    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Flex Gym', 'slug' => 'flex-gym', 'business_type' => 'gym']);
        app(TenantContext::class)->set($this->tenant);
        $this->member = Party::create(['name' => 'Member', 'phone' => '9822012345', 'birth_date' => today()->addDays(2)->format('Y-m-d')]);
        $this->plan = Plan::create([
            'name' => 'Monthly', 'duration_months' => 1, 'price_paise' => 100000,
            'joining_fee_paise' => 10000, 'gst_rate' => 0, 'active' => true,
        ]);
    }

    public function test_join_creates_invoice_dates_and_part_payment(): void
    {
        $m = app(MembershipService::class)->join($this->member, $this->plan, '2026-01-31', 500, 'cash');
        $this->assertSame('2026-01-31', $m->start_on->toDateString());
        $this->assertSame('2026-02-28', $m->end_on->toDateString()); // clamped, never Mar 3
        $this->assertSame(110000, $m->invoice->total_paise); // price + joining fee
        $this->assertSame('partial', $m->invoice->fresh()->status);
        $this->assertSame(60000, $m->invoice->duePaise());
    }

    public function test_early_renewal_keeps_unused_days(): void
    {
        $svc = app(MembershipService::class);
        $m = $svc->join($this->member, $this->plan, '2026-12-01');
        $this->assertSame('2027-01-01', $m->end_on->toDateString());
        $renewed = $svc->renew($m, 0, 'cash', '2026-12-10');
        $this->assertSame('2027-01-02', $renewed->start_on->toDateString());
        $this->assertSame('2027-02-02', $renewed->end_on->toDateString());
        $this->assertSame(100000, $renewed->invoice->total_paise); // no joining fee on renewal
    }

    public function test_lapsed_renewal_starts_today_and_freeze_shifts_end(): void
    {
        $svc = app(MembershipService::class);
        $m = $svc->join($this->member, $this->plan, '2026-01-01');
        $renewed = $svc->renew($m, 0, 'cash', '2026-03-15');
        $this->assertSame('2026-03-15', $renewed->start_on->toDateString());

        $frozen = $svc->freeze($renewed, '2026-03-20', 10);
        $this->assertSame('2026-04-25', $frozen->end_on->toDateString());
        $this->assertSame(10, $frozen->frozen_days_total);
        $this->assertCount(1, $frozen->freezes);

        $old = $svc->join(Party::create(['name' => 'Old', 'phone' => '9890098900']), $this->plan, '2026-01-01');
        try {
            $svc->freeze($old, '2026-03-01', 5); // from_on is after end_on (2026-02-01)
            $this->fail('freezing an expired membership should throw');
        } catch (\InvalidArgumentException) {
            $this->assertSame('2026-02-01', $old->fresh()->end_on->toDateString());
        }
    }

    public function test_checkin_idempotent_same_day_and_by_phone(): void
    {
        $svc = app(MembershipService::class);
        $m = $svc->join($this->member, $this->plan, today()->toDateString());
        $r1 = $svc->checkInByPhone('9822012345');
        $r2 = $svc->checkInByPhone('09822012345');
        $this->assertTrue($r1['created']);
        $this->assertFalse($r2['created']);
        $this->assertSame($r1['checkin']->id, $r2['checkin']->id);
        $this->assertSame(1, $m->checkins()->count());
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000040', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('gym.plans.index'))->assertOk();
        $this->actingAs($owner)->get(route('gym.memberships.index'))->assertOk();
        $this->actingAs($owner)->get(route('gym.checkin.page'))->assertOk();
        $this->actingAs($owner)->get(route('gym.memberships.lists'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-g', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000041', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('gym.plans.index'))->assertNotFound();
    }

    public function test_cross_tenant_membership_404(): void
    {
        $m = app(MembershipService::class)->join($this->member, $this->plan, today()->toDateString());
        $other = Tenant::create(['name' => 'Other Gym', 'slug' => 'other-gym', 'business_type' => 'gym']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000042', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('gym.memberships.show', $m))->assertNotFound();
    }

    public function test_expiring_and_birthday_lists(): void
    {
        app(MembershipService::class)->join($this->member, $this->plan, today()->subDays(25)->toDateString());
        $this->assertSame(1, \App\Gym\Models\Membership::expiringSoon()->count());

        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000043', 'password' => 'secret-pass-1']);
        $resp = $this->actingAs($owner)->get(route('gym.memberships.lists'))->assertOk();
        $resp->assertSee($this->member->name);
    }
}
