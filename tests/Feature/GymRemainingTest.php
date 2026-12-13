<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Gym\Models\GymClass;
use App\Gym\Models\Plan;
use App\Gym\Services\GymFeatureService;
use App\Gym\Services\MembershipService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GymRemainingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Flex Gym', 'slug' => 'flex-gym-r', 'business_type' => 'gym']);
        app(TenantContext::class)->set($this->tenant);
        $this->plan = Plan::create([
            'name' => 'Monthly', 'duration_months' => 1, 'price_paise' => 100000,
            'joining_fee_paise' => 0, 'gst_rate' => 0, 'active' => true,
        ]);
    }

    public function test_pt_pack_sell_and_consume_until_exhausted(): void
    {
        $party = Party::create(['name' => 'Member', 'phone' => '9822012345']);
        $svc = app(GymFeatureService::class);
        $pack = $svc->sellPtPack($party, 'PT x2', 2, 2000, 2000, 'upi', 'Coach Ravi');
        $this->assertSame(2, $pack->remaining_sessions);
        $svc->consumePtSession($pack);
        $svc->consumePtSession($pack->fresh());
        $this->assertSame(0, $pack->fresh()->remaining_sessions);
        $this->expectException(\InvalidArgumentException::class);
        $svc->consumePtSession($pack->fresh());
    }

    public function test_class_seat_limit_and_duplicate_booking(): void
    {
        $svc = app(GymFeatureService::class);
        $memberships = app(MembershipService::class);
        $class = GymClass::create(['name' => 'Yoga 7am', 'schedule_text' => 'Mon/Wed/Fri', 'capacity' => 1]);
        $m1 = $memberships->join(Party::create(['name' => 'A', 'phone' => '9822012345']), $this->plan, today()->toDateString());
        $m2 = $memberships->join(Party::create(['name' => 'B', 'phone' => '9890098900']), $this->plan, today()->toDateString());

        $svc->bookClass($class, $m1, today()->toDateString());
        try {
            $svc->bookClass($class, $m2, today()->toDateString());
            $this->fail('full class should reject');
        } catch (\InvalidArgumentException) {
            $this->assertSame(1, $class->bookings()->count());
        }
        // Different day has seats again.
        $svc->bookClass($class, $m2, today()->addDay()->toDateString());
        $this->assertSame(2, $class->bookings()->count());
    }

    public function test_referral_discount_for_active_referrer(): void
    {
        $svc = app(MembershipService::class);
        $referrer = Party::create(['name' => 'Old Member', 'phone' => '9822012345']);
        $svc->join($referrer, $this->plan, today()->toDateString());

        $new = Party::create(['name' => 'New Member', 'phone' => '9890098900']);
        $m = $svc->join($new, $this->plan, today()->toDateString(), 0, 'cash', $referrer, 'Coach Ravi');
        $this->assertSame($referrer->id, $m->referred_by_party_id);
        $this->assertSame('Coach Ravi', $m->trainer_name);
        $this->assertSame(90000, $m->invoice->fresh()->total_paise); // 10% referral discount
    }

    public function test_measurement_and_pages(): void
    {
        $m = app(MembershipService::class)->join(
            Party::create(['name' => 'M', 'phone' => '9822012345']), $this->plan, today()->toDateString(),
        );
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001300', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->post(route('gym.memberships.measurements.store', $m), [
            'on_date' => today()->toDateString(), 'weight_kg' => 72.5, 'height_cm' => 175,
        ])->assertRedirect();
        $this->assertSame(1, $m->measurements()->count());

        $this->actingAs($owner)->get(route('gym.pt.index'))->assertOk();
        $this->actingAs($owner)->get(route('gym.classes.index'))->assertOk();
        $this->actingAs($owner)->get(route('gym.memberships.show', $m))->assertOk();
    }
}
