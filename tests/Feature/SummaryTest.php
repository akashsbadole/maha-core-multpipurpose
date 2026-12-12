<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\SummaryService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_day_figures_add_up(): void
    {
        $tenant = Tenant::create(['name' => 'Shop', 'slug' => 'shop', 'business_type' => 'retail']);
        app(TenantContext::class)->set($tenant);

        $a = Party::create(['name' => 'Alpha']);
        $b = Party::create(['name' => 'Beta']);
        $today = today()->toDateString();
        $line = fn (string $rate) => [['description' => 'Goods', 'qty' => '1', 'rate' => $rate, 'gst_rate' => '0']];

        $i1 = app(InvoiceService::class)->create($a, ['issue_date' => $today, 'lines' => $line('1000')]);
        app(InvoiceService::class)->create($b, ['issue_date' => $today, 'due_date' => today()->subDay()->toDateString(), 'lines' => $line('500')]);
        app(PaymentService::class)->record($a, 30000, ['method' => 'cash', 'paid_on' => $today], $i1->id);
        app(PaymentService::class)->record($a, 10000, ['method' => 'upi', 'paid_on' => $today], $i1->id);

        $s = app(SummaryService::class)->build($today, 'retail');

        $this->assertSame(2, $s['billed_count']);
        $this->assertSame(150000, $s['billed_paise']);
        $this->assertSame(40000, $s['collected_paise']);
        $this->assertSame(['cash' => 30000, 'upi' => 10000], $s['by_method']);
        $this->assertSame(110000, $s['still_due_paise']);
        $this->assertSame(110000, $s['receivable_paise']);
        $this->assertSame(50000, $s['overdue_paise']);               // Beta's bill was due yesterday
        $this->assertSame('Alpha', $s['top_debtors'][0]['name']);
        $this->assertSame('promises_due', $s['extras'][0]['key']);
    }

    public function test_summary_page_is_owner_only(): void
    {
        $tenant = Tenant::create(['name' => 'Shop', 'slug' => 'shop', 'business_type' => 'retail']);
        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => '919876543210', 'role' => 'owner', 'password' => 'secret-pass-1']);
        $staff = User::create(['tenant_id' => $tenant->id, 'name' => 'Clerk', 'phone' => '919876500009', 'role' => 'staff', 'password' => 'secret-pass-1']);

        $this->actingAs($staff)->get(route('summary.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('summary.index'))->assertOk();
        $this->actingAs($owner)->get(route('summary.index', ['date' => 'garbage']))->assertOk();
    }
}
