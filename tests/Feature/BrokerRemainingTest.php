<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Broker\Models\Lead;
use App\Broker\Models\Property;
use App\Broker\Services\RentalService;
use App\Broker\Support\LeadCsv;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrokerRemainingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Broker', 'slug' => 'broker-r', 'business_type' => 'broker']);
        app(TenantContext::class)->set($this->tenant);
    }

    public function test_csv_parse_and_import_skips_duplicates(): void
    {
        $parsed = LeadCsv::parse("Asha\t9822012345\tbuy\t5500000\tKothrud\t2\tPortal\nBadRow\n");
        $this->assertCount(1, $parsed['rows']);
        $this->assertCount(1, $parsed['errors']);

        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001900', 'password' => 'secret-pass-1']);
        $csv = "Asha\t9822012345\tbuy\t5500000\tKothrud\t2\tPortal\nAsha Again\t9822012345\tbuy\t5500000\tKothrud\t2\tPortal\n";
        $this->actingAs($owner)->post(route('broker.leads.import.store'), ['rows' => $csv])
            ->assertRedirect(route('broker.leads.index'));
        $this->assertSame(1, Lead::count());
        $this->assertSame(550000000, Lead::first()->budget_max_paise);
    }

    public function test_csv_import_all_or_nothing_on_bad_row(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001901', 'password' => 'secret-pass-1']);
        $resp = $this->actingAs($owner)->post(route('broker.leads.import.store'), ['rows' => "OnlyOneField\n"]);
        $resp->assertSessionHas('import_errors');
        $this->assertSame(0, Lead::count());
    }

    public function test_rental_invoice_and_payment_marks_paid(): void
    {
        $property = Property::create([
            'owner_name' => 'Owner', 'title' => '1BHK', 'price_paise' => 1500000, 'kind' => 'rent', 'status' => 'available',
        ]);
        $tenantParty = Party::create(['name' => 'Tenant', 'phone' => '9822012345']);
        $rental = \App\Broker\Models\Rental::create([
            'property_id' => $property->id, 'tenant_party_id' => $tenantParty->id,
            'monthly_rent_paise' => 1500000, 'due_day' => 5, 'active' => true,
        ]);

        $invoice = app(RentalService::class)->recordRentPayment($rental, 15000, 'upi', today()->toDateString());
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(1500000, $invoice->total_paise);
        $this->assertNotNull($rental->fresh()->last_paid_on);
        $this->assertFalse($rental->fresh()->isDue());
        $this->assertSame(1, Invoice::count());
    }

    public function test_agent_assignment_and_pages(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001902', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->post(route('broker.leads.store'), [
            'name' => 'Buyer', 'phone' => '9822012345', 'intent' => 'buy', 'stage' => 'new', 'assigned_agent' => 'Sneha',
        ])->assertRedirect(route('broker.leads.index'));
        $this->assertSame('Sneha', Lead::first()->assigned_agent);

        $this->actingAs($owner)->get(route('broker.leads.import'))->assertOk();
        $this->actingAs($owner)->get(route('broker.rentals.index'))->assertOk();
        $this->actingAs($owner)->get(route('broker.properties.index'))->assertOk();
    }
}
