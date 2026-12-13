<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LedgerService;
use App\Events\Models\Booking;
use App\Events\Models\Resource;
use App\Events\Services\BookingService;
use App\Events\Services\QuoteService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventsModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $party;
    private Resource $resource;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Hall Co', 'slug' => 'hall-co', 'business_type' => 'events']);
        app(TenantContext::class)->set($this->tenant);
        $this->party = Party::create(['name' => 'Host', 'phone' => '9822012345']);
        $this->resource = Resource::create(['name' => 'Main Hall', 'kind' => 'hall', 'capacity' => 500, 'active' => true]);
    }

    private function bookingData(array $overrides = []): array
    {
        return array_merge([
            'party_id' => $this->party->id,
            'resource_id' => $this->resource->id,
            'title' => 'Wedding',
            'date_from' => '2026-12-20',
            'date_to' => '2026-12-20',
            'slot' => 'morning',
            'stage' => 'enquiry',
            'retained_pct' => 20,
        ], $overrides);
    }

    public function test_overlap_blocked_same_slot_allowed_other_slot_and_full_day_blocks(): void
    {
        $svc = app(BookingService::class);
        $svc->create($this->bookingData(['stage' => 'tentative', 'hold_expires_on' => today()->addDays(3)->toDateString()]));

        $this->expectException(\InvalidArgumentException::class);
        try {
            $svc->create($this->bookingData(['title' => 'Clash', 'stage' => 'tentative', 'hold_expires_on' => today()->addDays(3)->toDateString()]));
        } catch (\InvalidArgumentException) {
            // other slot on same day is allowed
            $ok = $svc->create($this->bookingData(['title' => 'Evening', 'slot' => 'evening', 'stage' => 'tentative', 'hold_expires_on' => today()->addDays(3)->toDateString()]));
            $this->assertNotNull($ok->id);
            // full_day clashes with morning
            $svc->create($this->bookingData(['title' => 'Full', 'slot' => 'full_day', 'date_from' => '2026-12-21', 'date_to' => '2026-12-21', 'stage' => 'tentative', 'hold_expires_on' => today()->addDays(3)->toDateString()]));
            $svc->create($this->bookingData(['title' => 'Full clash', 'slot' => 'morning', 'date_from' => '2026-12-21', 'date_to' => '2026-12-21', 'stage' => 'confirmed']));
            $this->fail('full_day should clash');
        }
    }

    public function test_expired_tentative_does_not_block(): void
    {
        $svc = app(BookingService::class);
        $svc->create($this->bookingData(['stage' => 'tentative', 'hold_expires_on' => today()->subDay()->toDateString()]));
        $ok = $svc->create($this->bookingData(['title' => 'After expiry', 'stage' => 'tentative', 'hold_expires_on' => today()->addDays(2)->toDateString()]));
        $this->assertNotNull($ok->id);
    }

    public function test_confirm_requires_advance_then_quote_accept_invoices(): void
    {
        $svc = app(BookingService::class);
        $booking = $svc->create($this->bookingData());

        try {
            $svc->setStage($booking, 'confirmed');
            $this->fail('confirm without advance should throw');
        } catch (\InvalidArgumentException) {
            $this->assertSame('enquiry', $booking->fresh()->stage);
        }

        $svc->recordDeposit($booking, 300, 'upi', today()->toDateString());
        $svc->setStage($booking, 'confirmed');
        $this->assertSame('confirmed', $booking->fresh()->stage);

        $quote = app(QuoteService::class)->create($booking, [
            ['description' => 'Hall rent', 'qty' => 1, 'rate' => '100000', 'gst_rate' => '0'],
            ['description' => 'Catering plates', 'qty' => 200, 'rate' => '500', 'gst_rate' => '0'],
        ]);
        $invoice = app(QuoteService::class)->accept($quote, today()->toDateString());
        $this->assertSame(20000000, $invoice->total_paise); // 100000 + 200*500 rupees
        $this->assertSame('partial', $invoice->fresh()->status); // deposit advance applied
    }

    public function test_cancellation_retained_percentage_and_refund(): void
    {
        $svc = app(BookingService::class);
        $booking = $svc->create($this->bookingData(['retained_pct' => 20]));
        $svc->recordDeposit($booking, 1000, 'cash', today()->toDateString());
        $quote = app(QuoteService::class)->create($booking, [
            ['description' => 'Hall', 'qty' => 1, 'rate' => '100000', 'gst_rate' => '0'],
        ]);
        app(QuoteService::class)->accept($quote, today()->toDateString());
        $svc->setStage($booking, 'confirmed');

        $cancelled = $svc->cancel($booking);
        $this->assertSame('cancelled', $cancelled->stage);
        $invoice = $cancelled->invoice->fresh();
        $this->assertSame(2000000, $invoice->total_paise); // retained 20% of ₹100,000
        // Paid ₹1,000 advance; retained ₹20,000 billed, balance owed = 19,000.
        // No refund because retained > paid.
        $this->assertSame(1900000, app(LedgerService::class)->balance($this->party));
    }

    public function test_cancellation_refunds_excess_advance(): void
    {
        $svc = app(BookingService::class);
        $booking = $svc->create($this->bookingData(['retained_pct' => 10]));
        $quote = app(QuoteService::class)->create($booking, [
            ['description' => 'Hall', 'qty' => 1, 'rate' => '10000', 'gst_rate' => '0'],
        ]);
        app(QuoteService::class)->accept($quote, today()->toDateString());
        $svc->recordDeposit($booking, 5000, 'cash', today()->toDateString()); // pays invoice partially via prefer
        $svc->setStage($booking, 'confirmed');

        $svc->cancel($booking);
        $invoice = $booking->fresh()->invoice->fresh();
        $this->assertSame(100000, $invoice->total_paise); // retained 10% of ₹10,000
        // Paid 5000, retained 1000 => refund 4000; net balance back to 0.
        $this->assertSame(0, app(LedgerService::class)->balance($this->party));
        $this->assertSame(400000, app(LedgerService::class)->refunded($this->party));
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $svc = app(BookingService::class);
        $booking = $svc->create($this->bookingData());
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000050', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('events.calendar'))->assertOk();
        $this->actingAs($owner)->get(route('events.bookings.index'))->assertOk();
        $this->actingAs($owner)->get(route('events.bookings.show', $booking))->assertOk();
        $this->actingAs($owner)->get(route('events.resources.index'))->assertOk();
        $this->actingAs($owner)->get(route('events.auspicious.index'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-e', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000051', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('events.bookings.index'))->assertNotFound();
    }

    public function test_cross_tenant_booking_404(): void
    {
        $booking = app(BookingService::class)->create($this->bookingData());
        $other = Tenant::create(['name' => 'Other Hall', 'slug' => 'other-hall', 'business_type' => 'events']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000052', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('events.bookings.show', $booking))->assertNotFound();
    }

    public function test_booking_pdf_route_responds(): void
    {
        $booking = app(BookingService::class)->create($this->bookingData());
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000053', 'password' => 'secret-pass-1']);
        $resp = $this->actingAs($owner)->get(route('events.bookings.pdf', $booking));
        $this->assertContains($resp->status(), [200, 503]);
    }
}
