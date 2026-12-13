<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Dairy\Models\Commodity;
use App\Dairy\Services\CollectionService;
use App\Dairy\Services\CycleService;
use App\Dairy\Services\PassbookService;
use App\Dairy\Services\ProduceService;
use App\Dairy\Services\RateChartService;
use App\Dairy\Support\RateLookup;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DairyModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $farmer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Dairy Co', 'slug' => 'dairy-co', 'business_type' => 'dairy']);
        app(TenantContext::class)->set($this->tenant);
        $this->farmer = Party::create(['name' => 'Farmer', 'phone' => '9822012345']);
        \App\Dairy\Models\Farmer::create(['party_id' => $this->farmer->id, 'code' => 'F1', 'village' => 'Rampur']);
    }

    private function chart(): void
    {
        app(RateChartService::class)->create('2026-12-01', [
            ['fat_min' => 3.0, 'fat_max' => 3.4, 'snf_min' => null, 'snf_max' => null, 'rate' => '30'],
            ['fat_min' => 3.5, 'fat_max' => 4.0, 'snf_min' => 8.5, 'snf_max' => null, 'rate' => '34'],
            ['fat_min' => 3.5, 'fat_max' => 4.0, 'snf_min' => null, 'snf_max' => null, 'rate' => '32'],
        ], 'Dec chart');
    }

    public function test_rate_lookup_boundaries(): void
    {
        $lines = [
            ['fat_min' => 3.5, 'fat_max' => 4.0, 'snf_min' => 8.5, 'snf_max' => null, 'rate_paise_per_litre' => 3400],
            ['fat_min' => 3.5, 'fat_max' => 4.0, 'snf_min' => null, 'snf_max' => null, 'rate_paise_per_litre' => 3200],
        ];
        $this->assertSame(3400, RateLookup::findRate($lines, 3.5, 8.5));
        $this->assertSame(3200, RateLookup::findRate($lines, 4.0, 8.0));
        $this->assertNull(RateLookup::findRate($lines, 4.1, 9.0));
    }

    public function test_collection_amount_and_duplicate_rejected(): void
    {
        $this->chart();
        $svc = app(CollectionService::class);
        $c = $svc->record($this->farmer, '2026-12-05', 'morning', 10.5, 3.8, 8.7);
        $this->assertSame(3400, $c->rate_paise_per_litre);
        $this->assertSame(35700, $c->amount_paise); // 10.5 x ₹34

        $this->expectException(\InvalidArgumentException::class);
        $svc->record($this->farmer, '2026-12-05', 'morning', 5, 3.8, 8.7);
    }

    public function test_collection_without_rate_chart_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(CollectionService::class)->record($this->farmer, '2026-12-05', 'morning', 5, 3.8, 8.7);
    }

    public function test_cycle_close_deductions_and_pay(): void
    {
        $this->chart();
        $svc = app(CollectionService::class);
        $svc->record($this->farmer, '2026-12-02', 'morning', 10, 3.0, 8.0); // ₹300
        $svc->record($this->farmer, '2026-12-03', 'evening', 10, 3.0, 8.0); // ₹300

        $cycles = app(CycleService::class);
        $cycle = $cycles->closeCycle($this->farmer, '2026-12-01', '2026-12-10', [
            ['kind' => 'feed', 'label' => 'Feed bag', 'amount' => 150],
            ['kind' => 'vet', 'label' => 'Visit', 'amount' => 50],
        ]);
        $this->assertSame(60000, $cycle->gross_paise);
        $this->assertSame(40000, $cycle->net_payable_paise);
        $this->assertSame(40000, $cycle->payable->duePaise());

        $cycles->payCycle($cycle, 400, 'upi', '2026-12-11');
        $this->assertTrue($cycle->fresh()->isPaid());
    }

    public function test_advance_applies_to_next_cycle_payable(): void
    {
        $this->chart();
        app(CollectionService::class)->record($this->farmer, '2026-12-02', 'morning', 10, 3.0, 8.0);
        $cycles = app(CycleService::class);
        $cycles->advanceToFarmer($this->farmer, 100, 'cash', '2026-12-02');

        $cycle = $cycles->closeCycle($this->farmer, '2026-12-01', '2026-12-10');
        $this->assertSame(30000, $cycle->net_payable_paise);
        $this->assertSame(10000, $cycle->payable->paid_paise); // advance allocated
        $this->assertSame(20000, $cycle->payable->duePaise());
    }

    public function test_passbook_entries_balance(): void
    {
        $this->chart();
        app(CollectionService::class)->record($this->farmer, '2026-12-02', 'morning', 10, 3.0, 8.0);
        $cycle = app(CycleService::class)->closeCycle($this->farmer, '2026-12-01', '2026-12-10');
        app(CycleService::class)->payCycle($cycle, 300, 'cash', '2026-12-11');

        $book = app(PassbookService::class)->entries($this->farmer, '2026-12-01', '2026-12-31');
        $this->assertSame(0, $book['total_paise']); // 300 credit - 300 payment
        $this->assertNotEmpty($book['entries']);
    }

    public function test_produce_slip_and_buyer_invoice(): void
    {
        $svc = app(ProduceService::class);
        $wheat = Commodity::create(['name' => 'Wheat']);
        $buyer = Party::create(['name' => 'Trader', 'phone' => '9890098900']);
        $svc->recordRate('2026-12-13', $wheat, 25, 1, 2); // ₹25/kg, hamali ₹1/kg, 2% commission

        $slip = $svc->recordSlip($this->farmer, $buyer, $wheat, '2026-12-13', 1100, 100);
        $this->assertSame(1000.0, (float) $slip->net_kg);
        $this->assertSame(2500000, $slip->amount_paise);
        $this->assertSame(100000, $slip->hamali_paise);
        $this->assertSame(50000, $slip->commission_paise);
        $this->assertSame(2350000, $slip->farmerPayablePaise());

        $invoice = $svc->invoiceBuyer([$slip->id], $buyer, '2026-12-13');
        $this->assertSame(2500000, $invoice->total_paise);
        $this->assertSame($invoice->id, $slip->fresh()->invoice_id);
    }

    public function test_tare_guard(): void
    {
        $svc = app(ProduceService::class);
        $wheat = Commodity::create(['name' => 'Wheat']);
        $svc->recordRate('2026-12-13', $wheat, 25);
        $this->expectException(\InvalidArgumentException::class);
        $svc->recordSlip($this->farmer, null, $wheat, '2026-12-13', 100, 200);
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000090', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('dairy.collections.index'))->assertOk();
        $this->actingAs($owner)->get(route('dairy.farmers.index'))->assertOk();
        $this->actingAs($owner)->get(route('dairy.rates.index'))->assertOk();
        $this->actingAs($owner)->get(route('dairy.cycles.index'))->assertOk();
        $this->actingAs($owner)->get(route('dairy.passbook.index'))->assertOk();
        $this->actingAs($owner)->get(route('dairy.produce.index'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-d', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000091', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('dairy.collections.index'))->assertNotFound();
    }

    public function test_cross_tenant_farmer_404(): void
    {
        $farmer = \App\Dairy\Models\Farmer::first();
        $other = Tenant::create(['name' => 'Other Dairy', 'slug' => 'other-dairy', 'business_type' => 'dairy']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000092', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->delete(route('dairy.farmers.destroy', $farmer))->assertNotFound();
    }
}
