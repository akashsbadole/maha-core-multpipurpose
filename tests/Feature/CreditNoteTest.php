<?php

namespace Tests\Feature;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CreditNoteService;
use App\Services\LedgerService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditNoteTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $party;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Co', 'slug' => 'co-cn', 'business_type' => 'retail']);
        app(TenantContext::class)->set($this->tenant);
        $this->party = Party::create(['name' => 'Cust', 'phone' => '9822012345']);
    }

    private function invoice(int $rupees = 1000): Invoice
    {
        return app(\App\Services\InvoiceService::class)->create($this->party, [
            'issue_date' => today()->toDateString(),
            'lines' => [['description' => 'Item', 'qty' => 1, 'rate' => $rupees, 'gst_rate' => '0']],
        ]);
    }

    public function test_credit_note_numbering_and_balance_effect(): void
    {
        $svc = app(CreditNoteService::class);
        $inv = $this->invoice();
        $a = $svc->issue($inv, 200, today()->toDateString(), 'Return');
        $b = $svc->issue($inv, 100, today()->toDateString(), 'Damage');
        $this->assertStringStartsWith('CN/', $a->number);
        $this->assertNotSame($a->number, $b->number);
        $this->assertSame(70000, $inv->fresh()->total_paise);
        $this->assertSame(70000, app(LedgerService::class)->balance($this->party));
        $this->assertSame(2, CreditNote::count());
    }

    public function test_credit_note_cannot_exceed_due(): void
    {
        $inv = $this->invoice(500);
        $this->expectException(\InvalidArgumentException::class);
        app(CreditNoteService::class)->issue($inv, 600, today()->toDateString());
    }

    public function test_credit_note_pdf_route_responds(): void
    {
        $inv = $this->invoice();
        $note = app(CreditNoteService::class)->issue($inv, 100, today()->toDateString());
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001100', 'password' => 'secret-pass-1']);
        $resp = $this->actingAs($owner)->get(route('credit-notes.pdf', $note));
        $this->assertContains($resp->status(), [200, 503]);
        $this->actingAs($owner)->get(route('invoices.show', $inv))->assertOk()->assertSee($note->number);
    }

    public function test_expired_trial_blocks_tenant_pages(): void
    {
        $expired = Tenant::create([
            'name' => 'Old Trial', 'slug' => 'old-trial', 'business_type' => 'retail',
            'plan' => 'trial', 'trial_ends_at' => now()->subDay(),
        ]);
        $user = User::create(['tenant_id' => $expired->id, 'name' => 'Owner', 'phone' => '919000001101', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get('/parties')->assertForbidden();

        $this->assertTrue($expired->isTrialExpired());
        $active = Tenant::create([
            'name' => 'Active Trial', 'slug' => 'active-trial', 'business_type' => 'retail',
            'plan' => 'trial', 'trial_ends_at' => now()->addDay(),
        ]);
        $this->assertFalse($active->fresh()->isTrialExpired());
        $paid = Tenant::create([
            'name' => 'Paid', 'slug' => 'paid-plan', 'business_type' => 'retail',
            'plan' => 'paid', 'trial_ends_at' => now()->subDay(),
        ]);
        $this->assertFalse($paid->isTrialExpired());
    }
}
