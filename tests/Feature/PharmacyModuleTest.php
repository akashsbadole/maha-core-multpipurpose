<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Pharmacy\Models\Batch;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Models\Refill;
use App\Pharmacy\Models\SaleLine;
use App\Pharmacy\Services\InsufficientStock;
use App\Pharmacy\Services\SaleService;
use App\Pharmacy\Support\ExpiryDate;
use App\Services\LedgerService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyModuleTest extends TestCase
{
    use RefreshDatabase;

    private function pharmacy(): Tenant
    {
        $tenant = Tenant::create(['name' => 'Sai Medical', 'slug' => 'sai-medical', 'business_type' => 'pharmacy']);
        app(TenantContext::class)->set($tenant);

        return $tenant;
    }

    private function product(string $name = 'Paracetamol 500mg', string $gst = '12'): Product
    {
        return Product::create(['name' => $name, 'unit' => 'strip', 'gst_rate' => $gst, 'reorder_level' => 5, 'active' => true]);
    }

    private function batch(Product $p, string $no, string $ym, int $mrpPaise, int $qty): Batch
    {
        return Batch::create([
            'product_id' => $p->id, 'batch_no' => $no, 'expiry_date' => ExpiryDate::endOfMonth($ym),
            'mrp_paise' => $mrpPaise, 'qty_in_stock' => $qty,
        ]);
    }

    public function test_cash_sale_uses_fefo_reduces_stock_and_is_paid(): void
    {
        $this->pharmacy();
        $p = $this->product();
        $early = $this->batch($p, 'A1', now()->addMonths(6)->format('Y-m'), 10000, 4);
        $late = $this->batch($p, 'B2', now()->addYears(2)->format('Y-m'), 11000, 10);

        $invoice = app(SaleService::class)->sell(null, [['product_id' => $p->id, 'qty' => 6]], 'cash');

        $this->assertSame(40000 + 22000, $invoice->total_paise);       // 4 x 100 + 2 x 110, GST included in MRP
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertTrue($invoice->tax_inclusive);
        $this->assertSame(0, $early->fresh()->qty_in_stock);
        $this->assertSame(8, $late->fresh()->qty_in_stock);
        $this->assertSame(2, SaleLine::count());
        $this->assertSame(62000, (int) Payment::sum('amount_paise'));
        $this->assertSame(SaleService::WALK_IN_NAME, $invoice->party->name);
        $this->assertSame($invoice->subtotal_paise + $invoice->tax_paise, $invoice->total_paise);
    }

    public function test_expired_batches_are_never_sold_and_shortage_changes_nothing(): void
    {
        $this->pharmacy();
        $p = $this->product();
        $expired = $this->batch($p, 'OLD', now()->subMonths(2)->format('Y-m'), 9000, 50);
        $ok = $this->batch($p, 'NEW', now()->addYear()->format('Y-m'), 10000, 3);

        try {
            app(SaleService::class)->sell(null, [['product_id' => $p->id, 'qty' => 5]], 'cash');
            $this->fail('Expected InsufficientStock');
        } catch (InsufficientStock $e) {
            $this->assertSame(3, $e->available);
        }

        $this->assertSame(50, $expired->fresh()->qty_in_stock);
        $this->assertSame(3, $ok->fresh()->qty_in_stock);
        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_credit_sale_to_customer_leaves_balance_and_creates_refill(): void
    {
        $this->pharmacy();
        $p = $this->product();
        $this->batch($p, 'A1', now()->addYear()->format('Y-m'), 25000, 10);
        $customer = Party::create(['name' => 'Suresh Patil', 'phone' => '9822012345']);

        $invoice = app(SaleService::class)->sell($customer, [['product_id' => $p->id, 'qty' => 2, 'refill_days' => 30]], 'credit');

        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertSame(50000, app(LedgerService::class)->balance($customer));
        $refill = Refill::firstOrFail();
        $this->assertSame($customer->id, $refill->party_id);
        $this->assertSame(today()->addDays(30)->toDateString(), $refill->due_on->toDateString());
    }

    public function test_walk_in_sales_do_not_create_refills_and_reuse_one_customer(): void
    {
        $this->pharmacy();
        $p = $this->product();
        $this->batch($p, 'A1', now()->addYear()->format('Y-m'), 5000, 10);

        $svc = app(SaleService::class);
        $svc->sell(null, [['product_id' => $p->id, 'qty' => 1, 'refill_days' => 30]], 'upi');
        $svc->sell(null, [['product_id' => $p->id, 'qty' => 1]], 'cash');

        $this->assertSame(0, Refill::count());
        $this->assertSame(1, Party::where('name', SaleService::WALK_IN_NAME)->count());
    }

    public function test_credit_sale_without_customer_is_rejected(): void
    {
        $this->pharmacy();
        $p = $this->product();
        $this->batch($p, 'A1', now()->addYear()->format('Y-m'), 5000, 10);

        $this->expectException(\InvalidArgumentException::class);
        app(SaleService::class)->sell(null, [['product_id' => $p->id, 'qty' => 1]], 'credit');
    }

    public function test_module_is_hidden_from_other_business_types(): void
    {
        $shop = Tenant::create(['name' => 'Shop', 'slug' => 'shop', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $shop->id, 'name' => 'Owner', 'phone' => '919876543210', 'password' => 'secret-pass-1']);

        $this->actingAs($user)->get(route('pharmacy.sale.create'))->assertNotFound();

        $store = Tenant::create(['name' => 'Medico', 'slug' => 'medico', 'business_type' => 'pharmacy']);
        $owner = User::create(['tenant_id' => $store->id, 'name' => 'Chemist', 'phone' => '919876500001', 'password' => 'secret-pass-1']);

        $this->actingAs($owner)->get(route('pharmacy.sale.create'))->assertOk();
    }
}
