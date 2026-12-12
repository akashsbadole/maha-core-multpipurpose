<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Retail\Services\BillingRule;
use App\Retail\Services\BillService;
use App\Services\LedgerService;
use App\Services\WalkInCustomer;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetailModuleTest extends TestCase
{
    use RefreshDatabase;

    private function shop(): Tenant
    {
        $tenant = Tenant::create(['name' => 'Patil Traders', 'slug' => 'patil-traders', 'business_type' => 'retail']);
        app(TenantContext::class)->set($tenant);

        return $tenant;
    }

    private function lines(): array
    {
        return [
            ['description' => 'Rice 25kg', 'qty' => '2', 'rate' => '1250', 'gst_rate' => '5'],
            ['description' => 'Oil 1L', 'qty' => '3', 'rate' => '180', 'gst_rate' => '5'],
        ];
    }

    public function test_cash_sale_to_walk_in_is_paid_in_full(): void
    {
        $this->shop();
        $svc = app(BillService::class);

        // exclusive pricing: (2500 + 540) x 1.05 = 3192
        $invoice = $svc->create(null, $this->lines(), false, 319200, 'cash', null);

        $this->assertSame(319200, $invoice->total_paise);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame(WalkInCustomer::NAME, $invoice->party->name);
        $this->assertSame(319200, (int) Payment::sum('amount_paise'));
    }

    public function test_partial_payment_leaves_udhari_for_a_named_customer(): void
    {
        $this->shop();
        $customer = Party::create(['name' => 'Shinde Kirana', 'phone' => '9890012345']);

        $invoice = app(BillService::class)->create($customer, $this->lines(), true, 100000, 'upi', today()->addDays(10)->toDateString());

        $this->assertSame(304000, $invoice->total_paise);               // inclusive: total equals the typed prices
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->status);
        $this->assertSame(204000, app(LedgerService::class)->balance($customer));
        $this->assertSame(today()->addDays(10)->toDateString(), $invoice->due_date->toDateString());
    }

    public function test_fully_credit_sale_and_payment_goes_to_this_bill_first(): void
    {
        $this->shop();
        $customer = Party::create(['name' => 'Deshmukh Hardware']);
        $svc = app(BillService::class);

        $first = $svc->create($customer, $this->lines(), true, 0, 'cash', today()->addDays(5)->toDateString());
        $second = $svc->create($customer, $this->lines(), true, 304000, 'cash', null);

        $this->assertSame(Invoice::STATUS_UNPAID, $first->fresh()->status);   // older udhari untouched
        $this->assertSame(Invoice::STATUS_PAID, $second->fresh()->status);
        $this->assertSame(304000, app(LedgerService::class)->balance($customer));
    }

    public function test_walk_in_cannot_leave_udhari_and_overpayment_is_refused(): void
    {
        $this->shop();
        $svc = app(BillService::class);

        foreach ([[null, 1000], [Party::create(['name' => 'X']), 999999999]] as [$party, $received]) {
            try {
                $svc->create($party, $this->lines(), true, $received, 'cash', null);
                $this->fail('Expected BillingRule');
            } catch (BillingRule $e) {
                $this->assertTrue(in_array($e->key, ['walk_in_full_payment', 'received_exceeds_total'], true));
            }
        }

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Payment::count());
    }

    public function test_module_is_hidden_from_other_business_types(): void
    {
        $other = Tenant::create(['name' => 'Society', 'slug' => 'society', 'business_type' => 'society']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Sec', 'phone' => '919876543210', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('retail.bill.create'))->assertNotFound();

        $shop = Tenant::create(['name' => 'Shop', 'slug' => 'shop', 'business_type' => 'retail']);
        $owner = User::create(['tenant_id' => $shop->id, 'name' => 'Owner', 'phone' => '919876500002', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('retail.bill.create'))->assertOk();
        $this->actingAs($owner)->get(route('retail.collections.index'))->assertOk();
    }
}
