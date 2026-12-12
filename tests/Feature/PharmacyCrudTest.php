<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Pharmacy\Models\Batch;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Models\SaleLine;
use App\Pharmacy\Services\SaleService;
use App\Pharmacy\Support\ExpiryDate;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyCrudTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private function pharmacyOwner(): User
    {
        $this->tenant = Tenant::create(['name' => 'Sai Medical', 'slug' => 'sai-medical', 'business_type' => 'pharmacy']);
        app(TenantContext::class)->set($this->tenant);

        $this->owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Chemist', 'phone' => '919876500001', 'password' => 'secret-pass-1']);

        return $this->owner;
    }

    private function product(string $name = 'Paracetamol 500mg'): Product
    {
        return Product::create(['name' => $name, 'unit' => 'strip', 'gst_rate' => '12', 'reorder_level' => 5, 'active' => true]);
    }

    private function batch(Product $p, string $no, string $ym, int $mrpPaise, int $qty): Batch
    {
        return Batch::create([
            'product_id' => $p->id, 'batch_no' => $no, 'expiry_date' => ExpiryDate::endOfMonth($ym),
            'mrp_paise' => $mrpPaise, 'qty_in_stock' => $qty,
        ]);
    }

    private function ym(int $monthsAhead): string
    {
        return now()->addMonths($monthsAhead)->format('Y-m');
    }

    /**
     * A walk-in cash sale of 2 from a batch of 10 (8 left), at MRP ₹100.
     *
     * @return array{0: Product, 1: Batch, 2: Invoice, 3: string}
     */
    private function soldBatch(): array
    {
        $p = $this->product();
        $ym = $this->ym(12);
        $batch = $this->batch($p, 'SOLD1', $ym, 10000, 10);
        $invoice = app(SaleService::class)->sell(null, [['product_id' => $p->id, 'qty' => 2]], 'cash');
        $batch->refresh();

        $this->assertSame(8, $batch->qty_in_stock);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);

        return [$p, $batch, $invoice, $ym];
    }

    public function test_product_with_batch_cannot_be_deleted(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product();
        $this->batch($p, 'A1', $this->ym(12), 10000, 5);

        $this->actingAs($owner)
            ->delete(route('pharmacy.products.destroy', $p))
            ->assertRedirect(route('pharmacy.products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $p->id]);
    }

    public function test_free_product_can_be_deleted(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product('Unused Medicine');

        $this->actingAs($owner)
            ->delete(route('pharmacy.products.destroy', $p))
            ->assertRedirect(route('pharmacy.products.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('products', ['id' => $p->id]);
        $this->assertSame(0, Product::count());
    }

    public function test_product_delete_is_tenant_isolated(): void
    {
        $owner = $this->pharmacyOwner();

        $other = Tenant::create(['name' => 'Other Medico', 'slug' => 'other-medico', 'business_type' => 'pharmacy']);
        $foreignId = app(TenantContext::class)->run($other, fn () => Product::create([
            'name' => 'Foreign Medicine', 'unit' => 'strip', 'gst_rate' => '12', 'reorder_level' => 0, 'active' => true,
        ])->id);

        $this->actingAs($owner)
            ->delete(route('pharmacy.products.destroy', $foreignId))
            ->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $foreignId]);
    }

    public function test_unsold_batch_edit_page_and_update(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product();
        $batch = $this->batch($p, 'A1', $this->ym(12), 10000, 10);
        $newExpiry = $this->ym(18);

        $this->actingAs($owner)
            ->get(route('pharmacy.stock.edit', $batch))
            ->assertOk()
            ->assertSee('A1', false);

        $this->actingAs($owner)
            ->put(route('pharmacy.stock.update', $batch), [
                'batch_no' => 'A1',
                'expiry' => $newExpiry,
                'qty' => 7,
                'mrp' => '125.50',
            ])
            ->assertRedirect(route('pharmacy.stock.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame(7, $batch->qty_in_stock);
        $this->assertSame(12550, $batch->mrp_paise);
        $this->assertSame(ExpiryDate::endOfMonth($newExpiry), $batch->expiry_date->toDateString());
    }

    public function test_sold_batch_mrp_only_update_succeeds_and_keeps_sale_snapshot(): void
    {
        $owner = $this->pharmacyOwner();
        [, $batch, , $ym] = $this->soldBatch(); // 8 left of 10, MRP ₹100

        $this->actingAs($owner)
            ->put(route('pharmacy.stock.update', $batch), [
                'batch_no' => 'SOLD1',
                'expiry' => $ym,
                'qty' => $batch->qty_in_stock,
                'mrp' => '150.00',
            ])
            ->assertRedirect(route('pharmacy.stock.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame(15000, $batch->mrp_paise);
        $this->assertSame(8, $batch->qty_in_stock);
        // Past sale lines keep their MRP snapshot; the new MRP is for future sales only.
        $this->assertSame(10000, (int) SaleLine::where('batch_id', $batch->id)->firstOrFail()->mrp_paise);
    }

    public function test_sold_batch_qty_change_is_rejected(): void
    {
        $owner = $this->pharmacyOwner();
        [, $batch, , $ym] = $this->soldBatch(); // 8 left of 10

        $this->actingAs($owner)
            ->from(route('pharmacy.stock.edit', $batch))
            ->put(route('pharmacy.stock.update', $batch), [
                'batch_no' => 'SOLD1',
                'expiry' => $ym,
                'qty' => 99,
                'mrp' => '100.00',
            ])
            ->assertSessionHasErrors('qty');

        $batch->refresh();
        $this->assertSame(8, $batch->qty_in_stock);
        $this->assertSame(10000, $batch->mrp_paise);
    }

    public function test_sold_batch_cannot_be_deleted(): void
    {
        $owner = $this->pharmacyOwner();
        [, $batch] = $this->soldBatch();

        $this->actingAs($owner)
            ->delete(route('pharmacy.stock.destroy', $batch))
            ->assertRedirect(route('pharmacy.stock.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('batches', ['id' => $batch->id]);
    }

    public function test_unsold_batch_can_be_deleted(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product();
        $batch = $this->batch($p, 'A1', $this->ym(12), 10000, 5);

        $this->actingAs($owner)
            ->delete(route('pharmacy.stock.destroy', $batch))
            ->assertRedirect(route('pharmacy.stock.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('batches', ['id' => $batch->id]);
        $this->assertSame(0, Batch::count());
    }

    public function test_stock_index_shows_zero_qty_batch(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product();
        $this->batch($p, 'ZERO9', $this->ym(12), 10000, 0);

        $this->actingAs($owner)
            ->get(route('pharmacy.stock.index'))
            ->assertOk()
            ->assertSee('ZERO9', false);
    }

    public function test_sales_index_lists_pharmacy_invoice_but_not_core_invoice(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product();
        $this->batch($p, 'A1', $this->ym(12), 10000, 10);
        $customer = Party::create(['name' => 'Suresh Patil', 'phone' => '9822012345']);

        $pharmacyInvoice = app(SaleService::class)->sell($customer, [['product_id' => $p->id, 'qty' => 1]], 'cash');

        // A core invoice for the same party, created through the core HTTP flow.
        // It has invoice items but no pharmacy sale lines, so it must not
        // appear in the pharmacy sales list.
        $this->actingAs($owner)
            ->post(route('invoices.store'), [
                'party_id' => $customer->id,
                'issue_date' => today()->toDateString(),
                'lines' => [
                    ['description' => 'Service charge', 'qty' => 1, 'rate' => 200, 'gst_rate' => '0'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $coreInvoice = Invoice::whereKeyNot($pharmacyInvoice->id)->orderByDesc('id')->firstOrFail();
        $this->assertNotSame($pharmacyInvoice->number, $coreInvoice->number);
        $this->assertSame(0, SaleLine::where('invoice_id', $coreInvoice->id)->count());

        $this->actingAs($owner)
            ->get(route('pharmacy.sales.index'))
            ->assertOk()
            ->assertSee($pharmacyInvoice->number, false)
            ->assertDontSee($coreInvoice->number, false);
    }

    public function test_voiding_credit_sale_restocks_batch(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product();
        $batch = $this->batch($p, 'A1', $this->ym(12), 10000, 10);
        $customer = Party::create(['name' => 'Suresh Patil', 'phone' => '9822012345']);

        $invoice = app(SaleService::class)->sell($customer, [['product_id' => $p->id, 'qty' => 3]], 'credit');
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertSame(7, $batch->fresh()->qty_in_stock);

        $this->actingAs($owner)
            ->from(route('invoices.show', $invoice))
            ->post(route('invoices.void', $invoice))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('status');

        $this->assertSame(Invoice::STATUS_VOID, $invoice->fresh()->status);
        $this->assertSame(10, $batch->fresh()->qty_in_stock);
    }

    public function test_voiding_paid_cash_sale_is_blocked_and_stock_unchanged(): void
    {
        $owner = $this->pharmacyOwner();
        [, $batch, $invoice] = $this->soldBatch(); // cash sale of 2, 8 left, invoice paid

        $this->actingAs($owner)
            ->from(route('invoices.show', $invoice))
            ->post(route('invoices.void', $invoice))
            ->assertRedirect(route('invoices.show', $invoice))
            ->assertSessionHas('error');

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(8, $batch->fresh()->qty_in_stock);
    }

    public function test_stock_store_same_batch_twice_merges_qty(): void
    {
        $owner = $this->pharmacyOwner();
        $p = $this->product();
        $payload = [
            'product_id' => $p->id,
            'batch_no' => 'MERGE1',
            'expiry' => $this->ym(12),
            'qty' => 5,
            'mrp' => '100.00',
            'purchase_price' => '80.00',
        ];

        $this->actingAs($owner)
            ->post(route('pharmacy.stock.store'), $payload)
            ->assertRedirect(route('pharmacy.stock.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        // Second receipt of the same batch (even typed in lower case) must
        // merge into the existing batch instead of failing with a 500.
        $this->actingAs($owner)
            ->post(route('pharmacy.stock.store'), [...$payload, 'batch_no' => 'merge1', 'qty' => 7])
            ->assertRedirect(route('pharmacy.stock.index'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Batch::where('product_id', $p->id)->where('batch_no', 'MERGE1')->count());
        $this->assertSame(12, (int) Batch::where('product_id', $p->id)->firstOrFail()->qty_in_stock);
    }
}
