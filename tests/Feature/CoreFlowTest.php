<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreFlowTest extends TestCase
{
    use RefreshDatabase;

    private function tenant(string $name): Tenant
    {
        return Tenant::create(['name' => $name, 'slug' => strtolower($name) . '-x']);
    }

    private function line(string $rate): array
    {
        return ['description' => 'Item', 'qty' => '1', 'rate' => $rate, 'gst_rate' => '0'];
    }

    public function test_tenant_data_is_isolated_and_fails_closed(): void
    {
        $ctx = app(TenantContext::class);
        $a = $this->tenant('A');
        $b = $this->tenant('B');

        $ctx->set($a);
        Party::create(['name' => 'Alpha customer']);
        $ctx->set($b);
        Party::create(['name' => 'Beta customer']);

        $ctx->set($a);
        $this->assertSame(1, Party::count());
        $this->assertSame('Alpha customer', Party::first()->name);

        $ctx->forget();
        $this->assertSame(0, Party::count());
    }

    public function test_invoice_numbers_are_sequential_per_tenant(): void
    {
        $ctx = app(TenantContext::class);
        $svc = app(InvoiceService::class);

        $ctx->set($this->tenant('A'));
        $party = Party::create(['name' => 'P']);
        $one = $svc->create($party, ['issue_date' => '2026-12-10', 'lines' => [$this->line('100')]]);
        $two = $svc->create($party, ['issue_date' => '2026-12-11', 'lines' => [$this->line('100')]]);

        $this->assertSame('INV/2026-27/0001', $one->number);
        $this->assertSame('INV/2026-27/0002', $two->number);

        $ctx->set($this->tenant('B'));
        $other = Party::create(['name' => 'Q']);
        $first = $svc->create($other, ['issue_date' => '2026-12-10', 'lines' => [$this->line('50')]]);
        $this->assertSame('INV/2026-27/0001', $first->number);
    }

    public function test_payment_is_allocated_oldest_first_and_ledger_balances(): void
    {
        $ctx = app(TenantContext::class);
        $ctx->set($this->tenant('A'));

        $party = Party::create(['name' => 'P', 'opening_balance_paise' => 10000]);
        $svc = app(InvoiceService::class);
        $old = $svc->create($party, ['issue_date' => '2026-11-01', 'lines' => [$this->line('1000')]]);
        $new = $svc->create($party, ['issue_date' => '2026-12-01', 'lines' => [$this->line('500')]]);

        $ledger = app(LedgerService::class);
        $this->assertSame(160000, $ledger->balance($party)); // 100 opening + 1000 + 500

        app(PaymentService::class)->record($party, 120000, ['method' => 'upi', 'paid_on' => '2026-12-05']);

        $this->assertSame(Invoice::STATUS_PAID, $old->fresh()->status);
        $this->assertSame(Invoice::STATUS_PARTIAL, $new->fresh()->status);
        $this->assertSame(20000, $new->fresh()->paid_paise);
        $this->assertSame(40000, $ledger->balance($party));
        $this->assertSame(0, $ledger->advance($party));
    }

    public function test_paid_invoice_cannot_be_voided(): void
    {
        $ctx = app(TenantContext::class);
        $ctx->set($this->tenant('A'));
        $party = Party::create(['name' => 'P']);
        $invoice = app(InvoiceService::class)->create($party, ['issue_date' => '2026-12-01', 'lines' => [$this->line('100')]]);
        app(PaymentService::class)->record($party, 5000, ['method' => 'cash', 'paid_on' => '2026-12-02']);

        $this->assertFalse(app(InvoiceService::class)->void($invoice->fresh()));
    }

    public function test_register_login_and_cross_tenant_access_is_blocked(): void
    {
        $this->post('/register', [
            'business_name' => 'Test Traders', 'business_type' => 'retail', 'name' => 'Owner',
            'phone' => '9876543210', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect(route('dashboard'));

        $user = User::firstOrFail();
        $this->assertSame(1, User::count());
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $other = $this->tenant('Other');
        $foreign = app(TenantContext::class)->run($other, fn () => Party::create(['name' => 'Secret']));

        $this->actingAs($user)->get(route('parties.show', $foreign->id))->assertNotFound();
    }
}
