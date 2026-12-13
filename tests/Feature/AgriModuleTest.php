<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Payable;
use App\Models\Tenant;
use App\Models\User;
use App\Agri\Models\FarmerProfile;
use App\Agri\Models\Product;
use App\Agri\Models\Season;
use App\Agri\Services\CreditSaleService;
use App\Agri\Services\PurchaseService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgriModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $farmer;
    private Party $company;
    private Season $season;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Agri Inputs', 'slug' => 'agri-inputs', 'business_type' => 'agri']);
        app(TenantContext::class)->set($this->tenant);
        $this->farmer = Party::create(['name' => 'Farmer', 'phone' => '9822012345']);
        $this->company = Party::create(['name' => 'SeedCo', 'phone' => '9890098900']);
        $this->season = Season::create(['name' => 'Kharif', 'year_label' => '2026']);
        FarmerProfile::create(['party_id' => $this->farmer->id, 'village' => 'Rampur', 'taluka' => 'Baramati', 'acres' => 5]);
    }

    private function purchase(float $qty = 100, string $rate = '500'): Product
    {
        $purchase = app(PurchaseService::class)->record($this->company, [
            'name' => 'Maize Seed', 'category' => 'seed', 'batch_no' => 'B1',
            'expiry_on' => '2027-06-01', 'gst_rate' => '0', 'rate' => $rate,
        ], $qty, 'INV-1', today()->toDateString());

        return $purchase->product;
    }

    public function test_purchase_creates_payable_and_stock(): void
    {
        $product = $this->purchase(100, '500');
        $this->assertSame(100.0, (float) $product->qty_in_stock);
        $payable = Payable::where('payee_id', $this->company->id)->first();
        $this->assertSame(5000000, $payable->amount_paise); // 100 x ₹500
        $payable2 = app(\App\Services\PayableService::class);
        $this->assertSame(5000000, $payable2->balanceOwed($this->company));

        // Second purchase same batch adds stock.
        $this->purchase(50, '500');
        $this->assertSame(150.0, (float) $product->fresh()->qty_in_stock);
    }

    public function test_credit_sale_decrements_stock_and_refuses_oversell(): void
    {
        $product = $this->purchase(10);
        $svc = app(CreditSaleService::class);
        $sale = $svc->sell($this->farmer, $this->season, [['product_id' => $product->id, 'qty' => 4]], today()->addMonths(4)->toDateString());
        $this->assertSame(6.0, (float) $product->fresh()->qty_in_stock);
        $this->assertSame(200000, $sale->invoice->total_paise); // 4 x ₹500

        $this->expectException(\InvalidArgumentException::class);
        $svc->sell($this->farmer, $this->season, [['product_id' => $product->id, 'qty' => 99]]);
    }

    public function test_early_payment_discount_and_late_no_discount(): void
    {
        $product = $this->purchase(10);
        $svc = app(CreditSaleService::class);
        $sale = $svc->sell($this->farmer, $this->season, [['product_id' => $product->id, 'qty' => 2]], null, 10, today()->addDays(10)->toDateString());
        // ₹1,000 bill, 10% early discount => pay ₹900 early settles.
        $paid = $svc->collect($sale->invoice, 900, 'cash', today()->toDateString());
        $this->assertSame('paid', $paid->status);
        $this->assertSame(90000, $paid->total_paise);

        $sale2 = $svc->sell($this->farmer, $this->season, [['product_id' => $product->id, 'qty' => 2]], null, 10, today()->subDay()->toDateString());
        $paid2 = $svc->collect($sale2->invoice, 900, 'cash', today()->toDateString());
        $this->assertSame('partial', $paid2->status); // late: no discount, ₹100 still due
        $this->assertSame(10000, $paid2->duePaise());
    }

    public function test_season_summary_recovery_and_bad_debt(): void
    {
        $product = $this->purchase(10);
        $svc = app(CreditSaleService::class);
        $s1 = $svc->sell($this->farmer, $this->season, [['product_id' => $product->id, 'qty' => 2]]);
        $svc->collect($s1->invoice, 1000, 'cash', today()->toDateString());
        $s2 = $svc->sell($this->farmer, $this->season, [['product_id' => $product->id, 'qty' => 2]]);
        $svc->writeOff($s2->invoice, 1000, 'crop failed');

        $summary = $svc->seasonSummary($this->season);
        $this->assertSame(200000, $summary['sales_paise']);
        $this->assertSame(100000, $summary['paid_paise']);
        $this->assertSame(100000, $summary['bad_debt_paise']);
        $this->assertSame(50.0, $summary['recovery_pct']);
    }

    public function test_village_outstanding(): void
    {
        $product = $this->purchase(10);
        app(CreditSaleService::class)->sell($this->farmer, $this->season, [['product_id' => $product->id, 'qty' => 2]]);
        $villages = app(CreditSaleService::class)->villageOutstanding();
        $this->assertSame(100000, $villages['Rampur']);
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000080', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('agri.sales.index'))->assertOk();
        $this->actingAs($owner)->get(route('agri.farmers.index'))->assertOk();
        $this->actingAs($owner)->get(route('agri.products.index'))->assertOk();
        $this->actingAs($owner)->get(route('agri.seasons.index'))->assertOk();
        $this->actingAs($owner)->get(route('agri.village'))->assertOk();
        $this->actingAs($owner)->get(route('agri.sales.create'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-a', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000081', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('agri.sales.index'))->assertNotFound();
    }

    public function test_cross_tenant_product_404(): void
    {
        $product = $this->purchase(10);
        $other = Tenant::create(['name' => 'Other Agri', 'slug' => 'other-agri', 'business_type' => 'agri']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000082', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->delete(route('agri.products.destroy', $product))->assertNotFound();
    }
}
