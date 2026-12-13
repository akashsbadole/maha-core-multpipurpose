<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Events\Models\Booking;
use App\Events\Models\Package;
use App\Events\Models\Resource;
use App\Events\Services\BookingService;
use App\Events\Services\EventsFeatureService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventsRemainingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Hall Co', 'slug' => 'hall-r', 'business_type' => 'events']);
        app(TenantContext::class)->set($this->tenant);
        $resource = Resource::create(['name' => 'Hall', 'kind' => 'hall', 'active' => true]);
        $party = Party::create(['name' => 'Host', 'phone' => '9822012345']);
        $this->booking = app(BookingService::class)->create([
            'party_id' => $party->id, 'resource_id' => $resource->id, 'title' => 'Wedding',
            'date_from' => '2026-12-20', 'date_to' => '2026-12-20', 'slot' => 'morning', 'stage' => 'enquiry',
        ]);
    }

    public function test_package_quote_and_plate_change(): void
    {
        $package = Package::create([
            'name' => 'Veg Thali', 'kind' => 'catering', 'price_paise' => 60000, 'active' => true,
        ]);
        $svc = app(EventsFeatureService::class);
        $quote = $svc->quoteFromPackage($this->booking, $package, 300);
        $this->assertSame(18000000, $quote->totalPaise()); // 300 x ₹600

        $line = $quote->lines()->first();
        $svc->changePlates($line, 250);
        $this->assertSame(15000000, $quote->fresh()->totalPaise());
    }

    public function test_vendor_payment_books_payable_and_pays(): void
    {
        $vendor = Party::create(['name' => 'DJ', 'phone' => '9890098900']);
        $payment = app(EventsFeatureService::class)->recordVendorPayment(
            $this->booking, $vendor, 'DJ booking', 15000, today()->toDateString(), 'upi',
        );
        $this->assertSame(1500000, $payment->amount_paise);
        $this->assertTrue($payment->payable->isSettled());
    }

    public function test_checklist_seed_and_toggle(): void
    {
        $svc = app(EventsFeatureService::class);
        $svc->seedDefaultChecklist($this->booking);
        $svc->seedDefaultChecklist($this->booking); // idempotent
        $this->assertSame(5, $this->booking->checklistItems()->count());

        $item = $this->booking->checklistItems()->first();
        $svc->toggleChecklistItem($item);
        $this->assertTrue($item->fresh()->done);
        $this->assertNotNull($item->fresh()->done_at);
    }

    public function test_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001400', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('events.packages.index'))->assertOk();
        $this->actingAs($owner)->get(route('events.bookings.show', $this->booking))->assertOk();
    }
}
