<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Broker\Models\Lead;
use App\Broker\Models\Property;
use App\Broker\Services\DealService;
use App\Broker\Services\LeadService;
use App\Broker\Support\LeadMatch;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrokerModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Broker Co', 'slug' => 'broker-co', 'business_type' => 'broker']);
        app(TenantContext::class)->set($this->tenant);
    }

    private function makeLead(array $overrides = []): Lead
    {
        return app(LeadService::class)->create(array_merge([
            'name' => 'Buyer', 'phone' => '9822012345', 'intent' => 'buy',
            'budget_min_paise' => 500000000, 'budget_max_paise' => 600000000,
            'locality' => 'Kothrud', 'bhk' => '2', 'stage' => 'new',
        ], $overrides));
    }

    public function test_duplicate_phone_blocked_then_allowed_with_override(): void
    {
        $svc = app(LeadService::class);
        $svc->create(['name' => 'First', 'phone' => '9822012345', 'intent' => 'buy', 'stage' => 'new']);

        try {
            $svc->create(['name' => 'Second', 'phone' => '09822012345', 'intent' => 'buy', 'stage' => 'new']);
            $this->fail('duplicate should throw');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame('duplicate_phone', $e->getMessage());
        }

        $svc->create(['name' => 'Second', 'phone' => '09822012345', 'intent' => 'buy', 'stage' => 'new', 'allow_duplicate' => true]);
        $this->assertSame(2, Lead::count());
        $this->assertNotEmpty($svc->duplicates());
    }

    public function test_matching_respects_budget_locality_bhk(): void
    {
        $lead = ['budget_min_paise' => 5000000, 'budget_max_paise' => 6000000, 'locality' => 'Kothrud', 'bhk' => '2'];
        $this->assertTrue(LeadMatch::fits($lead, ['price_paise' => 5500000, 'locality' => 'kothrud', 'bhk' => '2']));
        $this->assertFalse(LeadMatch::fits($lead, ['price_paise' => 7000000, 'locality' => 'Kothrud', 'bhk' => '2']));
        $this->assertFalse(LeadMatch::fits($lead, ['price_paise' => 5500000, 'locality' => 'Baner', 'bhk' => '2']));
        $this->assertFalse(LeadMatch::fits($lead, ['price_paise' => 5500000, 'locality' => 'Kothrud', 'bhk' => '3']));
        $this->assertTrue(LeadMatch::fits([], ['price_paise' => 1]));
    }

    public function test_deal_creates_commission_invoice_and_closes(): void
    {
        $lead = $this->makeLead();
        $property = Property::create([
            'owner_name' => 'Owner', 'title' => '2BHK Kothrud', 'locality' => 'Kothrud', 'bhk' => '2',
            'price_paise' => 550000000, 'kind' => 'sale', 'status' => 'available',
        ]);
        $payer = Party::create(['name' => 'Buyer Party', 'phone' => '9890098900']);

        $deal = app(DealService::class)->close($lead, $property, $payer, 2, today()->addDays(7)->toDateString());
        $this->assertSame(11000000, $deal->commission_paise); // 2% of ₹55,00,000
        $this->assertSame(11000000, $deal->invoice->total_paise);
        $this->assertSame('closed', $lead->fresh()->stage);
        $this->assertSame('closed', $property->fresh()->status);
    }

    public function test_followup_due_lists(): void
    {
        $this->makeLead(['next_follow_up_on' => today()->subDay()->toDateString()]);
        $this->makeLead(['name' => 'Future', 'phone' => '9890098901', 'next_follow_up_on' => today()->addDays(3)->toDateString()]);
        $this->assertSame(1, Lead::due(today()->toDateString())->count());
        $this->assertSame(2, Lead::due(today()->addDays(5)->toDateString())->count());
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $lead = $this->makeLead();
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000070', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('broker.leads.index'))->assertOk();
        $this->actingAs($owner)->get(route('broker.leads.show', $lead))->assertOk();
        $this->actingAs($owner)->get(route('broker.followups.index'))->assertOk();
        $this->actingAs($owner)->get(route('broker.properties.index'))->assertOk();
        $this->actingAs($owner)->get(route('broker.deals.index'))->assertOk();
        $this->actingAs($owner)->get(route('broker.visits.index'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-b', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000071', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('broker.leads.index'))->assertNotFound();
    }

    public function test_cross_tenant_lead_404(): void
    {
        $lead = $this->makeLead();
        $other = Tenant::create(['name' => 'Other Broker', 'slug' => 'other-broker', 'business_type' => 'broker']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000072', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('broker.leads.show', $lead))->assertNotFound();
    }

    public function test_visit_scheduling_moves_stage(): void
    {
        $lead = $this->makeLead();
        $property = Property::create([
            'owner_name' => 'Owner', 'title' => 'Flat', 'price_paise' => 550000000, 'kind' => 'sale', 'status' => 'available',
        ]);
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000073', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->post(route('broker.leads.visits.store', $lead), [
            'property_id' => $property->id,
            'scheduled_at' => today()->toDateString() . ' 11:00:00',
        ])->assertRedirect();
        $this->assertSame('visit_scheduled', $lead->fresh()->stage);
        $this->assertSame(1, $lead->visits()->count());
    }
}
