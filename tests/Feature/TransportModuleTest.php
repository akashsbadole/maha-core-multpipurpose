<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use App\Transport\Models\Driver;
use App\Transport\Models\Vehicle;
use App\Transport\Services\BillingService;
use App\Transport\Services\LrService;
use App\Transport\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransportModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Trans Co', 'slug' => 'trans-co', 'business_type' => 'transport']);
        app(TenantContext::class)->set($this->tenant);
    }

    private function consignor(): Party
    {
        return Party::create(['name' => 'Consignor', 'phone' => '9822012345']);
    }

    private function makeLr(Party $party, array $overrides = [])
    {
        return app(LrService::class)->create(array_merge([
            'lr_date' => today()->toDateString(),
            'consignor_party_id' => $party->id,
            'consignee_name' => 'Receiver',
            'from_place' => 'Pune',
            'to_place' => 'Mumbai',
            'goods_desc' => 'Boxes',
            'packages' => 5,
            'weight_kg' => 100,
            'freight_rupees' => 1000,
            'loading_rupees' => 100,
            'detention_rupees' => 0,
            'freight_type' => 'to_be_billed',
        ], $overrides));
    }

    public function test_lr_number_sequence_and_fy_format(): void
    {
        $party = $this->consignor();
        $a = $this->makeLr($party);
        $b = $this->makeLr($party);
        $this->assertMatchesRegularExpression('#^LR/\d{4}-\d{2}/0001$#', $a->number);
        $this->assertMatchesRegularExpression('#^LR/\d{4}-\d{2}/0002$#', $b->number);
    }

    public function test_paid_freight_records_payment(): void
    {
        $party = $this->consignor();
        $lr = $this->makeLr($party, ['freight_type' => 'paid', 'paid_now' => 1100, 'paid_now_method' => 'upi']);
        $this->assertSame(110000, (int) \App\Models\Payment::sum('amount_paise'));
        $this->assertNotNull($lr);
    }

    public function test_to_pay_deliver_invoices_and_collects(): void
    {
        $party = $this->consignor();
        $lr = $this->makeLr($party, ['freight_type' => 'to_pay']);
        $delivered = app(LrService::class)->deliver($lr, 1100, 'cash');
        $this->assertNotNull($delivered->delivered_on);
        $this->assertNotNull($delivered->invoice_id);
        $this->assertSame('paid', $delivered->invoice->fresh()->status);
        $this->assertSame(110000, $delivered->invoice->total_paise);
    }

    public function test_combined_bill_for_to_be_billed_lrs(): void
    {
        $party = $this->consignor();
        $a = $this->makeLr($party);
        $b = $this->makeLr($party, ['freight_rupees' => 500]);
        $invoice = app(BillingService::class)->billLrs($party->id, [$a->id, $b->id], today()->toDateString());
        $this->assertSame(170000, $invoice->total_paise); // (1000+100) + (500+100) rupees
        $this->assertSame($invoice->id, $a->fresh()->invoice_id);
        $this->assertSame($invoice->id, $b->fresh()->invoice_id);
        $this->assertSame(1, Invoice::count());
    }

    public function test_trip_profit_excludes_driver_advance(): void
    {
        $vehicle = Vehicle::create(['registration' => 'MH12AB1234']);
        $driver = Driver::create(['name' => 'Driver', 'phone' => '9890012345']);
        $trip = \App\Transport\Models\Trip::create([
            'vehicle_id' => $vehicle->id, 'driver_id' => $driver->id,
            'started_on' => today()->toDateString(), 'status' => 'in_transit',
        ]);
        $party = $this->consignor();
        $this->makeLr($party, ['trip_id' => $trip->id]);

        $svc = app(TripService::class);
        $svc->expenses($trip, 'diesel', 'Diesel', 400, null, 'cash');
        $svc->driverAdvance($trip, 200, 'cash');

        $profit = $svc->profit($trip);
        $this->assertSame(100000, $profit['freight_paise']);
        $this->assertSame(40000, $profit['expenses_paise']);
        $this->assertSame(60000, $profit['profit_paise']);
        $this->assertSame(20000, $profit['driver_advance_paise']);
    }

    public function test_vehicle_doc_alert_for_expired_insurance(): void
    {
        Vehicle::create(['registration' => 'MH12CD9999', 'insurance_on' => today()->subDay()->toDateString()]);
        $rows = \App\Transport\Support\DocExpiry::alerts(Vehicle::all(), today());
        $this->assertNotEmpty($rows);
        $this->assertSame('expired', $rows[0]['status']);
    }

    public function test_wrong_type_tenant_gets_404_and_pages_render(): void
    {
        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-t', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000002', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('transport.vehicles.index'))->assertNotFound();

        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000003', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('transport.vehicles.index'))->assertOk();
        $this->actingAs($owner)->get(route('transport.board'))->assertOk();
        $this->actingAs($owner)->get(route('transport.pending.index'))->assertOk();
        $this->actingAs($owner)->get(route('transport.alerts.index'))->assertOk();
        $this->actingAs($owner)->get(route('transport.lrs.create'))->assertOk();
    }

    public function test_cross_tenant_lr_is_404(): void
    {
        $party = $this->consignor();
        $lr = $this->makeLr($party);

        $other = Tenant::create(['name' => 'Other Trans', 'slug' => 'other-trans', 'business_type' => 'transport']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000004', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('transport.lrs.show', $lr))->assertNotFound();
    }

    public function test_lr_pdf_route_responds(): void
    {
        $party = $this->consignor();
        $lr = $this->makeLr($party);
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000005', 'password' => 'secret-pass-1']);
        $resp = $this->actingAs($owner)->get(route('transport.lrs.pdf', $lr));
        $this->assertContains($resp->status(), [200, 503]);
    }
}
