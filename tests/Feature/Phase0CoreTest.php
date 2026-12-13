<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payable;
use App\Models\PayablePayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Services\PayableService;
use App\Support\WhatsAppLink;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase0CoreTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Test Co', 'slug' => 'test-co', 'business_type' => 'retail']);
        app(TenantContext::class)->set($this->tenant);
    }

    private function party(): Party
    {
        return Party::create(['name' => 'Customer', 'phone' => '9822012345']);
    }

    private function invoice(Party $party, int $rupees = 1000): Invoice
    {
        return app(InvoiceService::class)->create($party, [
            'issue_date' => today()->toDateString(),
            'lines' => [['description' => 'Item', 'qty' => 1, 'rate' => $rupees, 'gst_rate' => '0']],
        ]);
    }

    public function test_invoice_adjustment_discount_and_guard(): void
    {
        $party = $this->party();
        $inv = $this->invoice($party);
        $svc = app(InvoiceService::class);

        $adjusted = $svc->applyAdjustment($inv, -20000, 'discount');
        $this->assertSame(80000, $adjusted->total_paise);
        $this->assertSame(-20000, $adjusted->adjustments()->first()->amount_paise);
        $this->assertSame(80000, (int) app(LedgerService::class)->balance($party));

        $this->expectException(\InvalidArgumentException::class);
        $svc->applyAdjustment($inv, -90000, 'discount');
    }

    public function test_payable_advance_allocation_and_reversal(): void
    {
        $vendor = Party::create(['name' => 'Vendor', 'phone' => '9890098900']);
        $svc = app(PayableService::class);

        // Pay before the payable exists: excess stays advance-to-payee.
        $svc->recordOutboundPayment($vendor, 30000, ['method' => 'cash', 'paid_on' => today()->toDateString()]);
        $this->assertSame(30000, $svc->advance($vendor));

        $payable = $svc->recordPayable($vendor, 100000, today()->toDateString());
        $this->assertSame(30000, $payable->fresh()->paid_paise);
        $this->assertSame(70000, $svc->balanceOwed($vendor));

        $payment = $svc->recordOutboundPayment($vendor, 70000, ['method' => 'upi', 'paid_on' => today()->toDateString()], $payable->id);
        $this->assertTrue($payable->fresh()->isSettled());

        $svc->reverseOutboundPayment($payment);
        $this->assertSame(70000, $svc->balanceOwed($vendor));
        $this->assertSame(0, PayablePayment::whereKey($payment->id)->count());
        $this->assertSame(1, Payable::count());
    }

    public function test_advance_refund_restores_party_balance(): void
    {
        $party = $this->party();
        app(PaymentService::class)->record($party, 50000, ['method' => 'cash', 'paid_on' => today()->toDateString()]);
        $this->assertSame(50000, app(LedgerService::class)->advance($party));
        $this->assertSame(-50000, app(LedgerService::class)->balance($party));

        app(PayableService::class)->recordOutboundPayment($party, 20000, [
            'method' => 'cash', 'paid_on' => today()->toDateString(),
        ], null, PayablePayment::KIND_REFUND);

        $this->assertSame(30000, app(LedgerService::class)->advance($party));
        $this->assertSame(-30000, app(LedgerService::class)->balance($party));
    }

    public function test_whatsapp_link_normalizes_phone(): void
    {
        $this->assertSame(
            'https://wa.me/919822012345?text=' . rawurlencode('नमस्कार'),
            WhatsAppLink::to('098220 12345', 'नमस्कार')
        );
        $this->assertNull(WhatsAppLink::to('123', 'x'));
    }

    public function test_new_business_types_and_permissions_exist(): void
    {
        foreach (['coaching', 'gym', 'events', 'tailor', 'salon', 'agri', 'dairy', 'transport', 'builder', 'photographer', 'broker'] as $type) {
            $this->assertContains($type, Tenant::TYPES);
            $this->assertArrayHasKey($type . '.manage', \App\Support\Permissions::catalogue()['Modules']);
        }
        $this->assertNotContains('panchayat', Tenant::TYPES);
    }

    public function test_party_birth_date_round_trips(): void
    {
        $party = Party::create(['name' => 'Bday', 'phone' => '9822012345', 'birth_date' => '1990-05-17']);
        $this->assertSame('1990-05-17', $party->fresh()->birth_date->toDateString());
    }

    public function test_user_with_stored_permissions_lacks_new_module_until_granted(): void
    {
        $user = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Staff', 'phone' => '919000000001', 'password' => 'secret-pass-1', 'role' => 'staff', 'permissions' => ['parties.view']]);
        $this->assertFalse($user->hasPermission('gym.manage'));
        $user->permissions = ['parties.view', 'gym.manage'];
        $user->save();
        $this->assertTrue($user->fresh()->hasPermission('gym.manage'));
    }
}
