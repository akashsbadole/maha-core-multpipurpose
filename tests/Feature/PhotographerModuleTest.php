<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Photographer\Models\Crew;
use App\Photographer\Services\AssignmentService;
use App\Photographer\Services\BookingService;
use App\Photographer\Services\DeliverableService;
use App\Photographer\Services\ProfitService;
use App\Photographer\Services\QuoteService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhotographerModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $party;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Studio', 'slug' => 'studio', 'business_type' => 'photographer']);
        app(TenantContext::class)->set($this->tenant);
        $this->party = Party::create(['name' => 'Client', 'phone' => '9822012345']);
    }

    private function booking(array $overrides = [])
    {
        return app(BookingService::class)->create($this->party, array_merge([
            'event_kind' => 'wedding',
            'event_on' => today()->addDays(5)->toDateString(),
            'time_from' => '10:00',
            'time_to' => '12:00',
        ], $overrides));
    }

    public function test_confirm_blocked_without_advance_then_allowed(): void
    {
        $svc = app(BookingService::class);
        $booking = $this->booking();
        try {
            $svc->confirm($booking);
            $this->fail('confirm without advance should throw');
        } catch (\InvalidArgumentException) {
            $this->assertSame('enquiry', $booking->fresh()->stage);
        }
        $svc->recordAdvance($booking, 1000, 'upi', today()->toDateString());
        $svc->confirm($booking);
        $this->assertSame('confirmed', $booking->fresh()->stage);
    }

    public function test_quote_accept_creates_invoice(): void
    {
        $booking = $this->booking();
        $quote = app(QuoteService::class)->createDraft($booking, [
            ['description' => 'Full day', 'qty' => 1, 'rate' => '15000', 'gst_rate' => '18'],
        ]);
        app(QuoteService::class)->send($quote);
        $invoice = app(QuoteService::class)->accept($quote);
        $this->assertSame(1770000, $invoice->total_paise);
        $this->assertSame($invoice->id, $booking->fresh()->invoice_id);
    }

    public function test_clash_warning_same_crew_same_date(): void
    {
        $crew = Crew::create(['name' => 'Suresh']);
        $svc = app(AssignmentService::class);
        $a = $this->booking();
        $b = $this->booking(['time_from' => '11:00', 'time_to' => '13:00']);
        $c = $this->booking(['event_on' => today()->addDays(9)->toDateString()]);

        $svc->assign($a, $crew, 'Lead', 500000);
        $result = $svc->assign($b, $crew, 'Second', 300000);
        $this->assertTrue($result['clashes']->contains('id', $a->id));

        $resultC = $svc->assign($c, $crew, 'Lead', 100000);
        $this->assertTrue($resultC['clashes']->isEmpty());
    }

    public function test_deliverable_overdue_and_profit(): void
    {
        $booking = $this->booking();
        $svc = app(DeliverableService::class);
        $svc->setDue($booking, 'edit', today()->subDay()->toDateString());
        $this->assertNotEmpty($svc->overdue($booking));

        app(QuoteService::class)->createDraft($booking, [
            ['description' => 'Pkg', 'qty' => 1, 'rate' => '10000', 'gst_rate' => '0'],
        ]);
        app(ProfitService::class)->expense($booking, 'Album', 200000, null, today()->toDateString(), 'cash');
        $profit = app(ProfitService::class)->forBooking($booking);
        $this->assertSame(1000000, $profit['invoiced_paise']);
        $this->assertSame(200000, $profit['costs_paise']);
        $this->assertSame(800000, $profit['profit_paise']);
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $booking = $this->booking();
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000020', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('photographer.bookings.index'))->assertOk();
        $this->actingAs($owner)->get(route('photographer.bookings.show', $booking))->assertOk();
        $this->actingAs($owner)->get(route('photographer.balances.index'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-p', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000021', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('photographer.bookings.index'))->assertNotFound();
    }

    public function test_cross_tenant_booking_404(): void
    {
        $booking = $this->booking();
        $other = Tenant::create(['name' => 'Other Studio', 'slug' => 'other-studio', 'business_type' => 'photographer']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000022', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('photographer.bookings.show', $booking))->assertNotFound();
    }
}
