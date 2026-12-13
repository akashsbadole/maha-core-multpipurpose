<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Photographer\Models\Booking;
use App\Photographer\Models\Gear;
use App\Photographer\Services\BookingService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhotographerRemainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_gear_assignment_and_review_link(): void
    {
        $tenant = Tenant::create(['name' => 'Studio', 'slug' => 'studio-r', 'business_type' => 'photographer']);
        app(TenantContext::class)->set($tenant);
        $party = Party::create(['name' => 'Client', 'phone' => '9822012345']);
        $booking = app(BookingService::class)->create($party, [
            'event_kind' => 'wedding', 'event_on' => today()->toDateString(), 'stage' => 'delivered',
        ]);

        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => '919000001500', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->post(route('photographer.gear.store'), [
            'name' => 'Camera A', 'status' => 'issued', 'assigned_booking_id' => $booking->id, 'note' => 'Lens 24-70',
        ])->assertRedirect();
        $gear = Gear::first();
        $this->assertSame($booking->id, $gear->assigned_booking_id);
        $this->assertSame('issued', $gear->status);

        $this->actingAs($owner)->get(route('photographer.gear.index'))->assertOk();
        $resp = $this->actingAs($owner)->get(route('photographer.bookings.show', $booking))->assertOk();
        $resp->assertSee('wa.me');
    }

    public function test_wrong_type_404_on_gear(): void
    {
        $tenant = Tenant::create(['name' => 'Shop', 'slug' => 'shop-gr', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => '919000001501', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('photographer.gear.index'))->assertNotFound();
    }
}
