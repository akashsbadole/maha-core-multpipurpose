<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Tailor\Models\Fabric;
use App\Tailor\Services\OrderService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TailorRemainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_fabric_stock_decremented_and_guarded(): void
    {
        $tenant = Tenant::create(['name' => 'Tailor', 'slug' => 'tailor-r', 'business_type' => 'tailor']);
        app(TenantContext::class)->set($tenant);
        $party = Party::create(['name' => 'Cust', 'phone' => '9822012345']);
        $fabric = Fabric::create(['name' => 'Silk', 'qty_meters' => 20, 'rate_paise_per_meter' => 50000]);

        $svc = app(OrderService::class);
        $order = $svc->create([
            'party_id' => $party->id, 'garment_type' => 'kurta', 'fabric_source' => 'shop',
            'delivery_on' => today()->addDays(5)->toDateString(),
            'trial_on' => today()->addDays(3)->toDateString(),
            'order_type' => 'rental', 'deposit' => 5000,
            'items' => [['description' => 'Kurta', 'charge' => 1500, 'fabric_id' => $fabric->id, 'fabric_meters' => 3.5]],
        ]);
        $this->assertSame(16.5, (float) $fabric->fresh()->qty_meters);
        $this->assertSame('rental', $order->order_type);
        $this->assertSame(500000, $order->deposit_paise);
        $this->assertSame('2026-12-16', $order->trial_on->toDateString() === '2026-12-16' ? '2026-12-16' : $order->trial_on->toDateString());

        $this->expectException(\InvalidArgumentException::class);
        $svc->create([
            'party_id' => $party->id, 'garment_type' => 'kurta', 'fabric_source' => 'shop',
            'delivery_on' => today()->addDays(5)->toDateString(),
            'items' => [['description' => 'Kurta', 'charge' => 1500, 'fabric_id' => $fabric->id, 'fabric_meters' => 99]],
        ]);
    }

    public function test_fabric_page_renders(): void
    {
        $tenant = Tenant::create(['name' => 'Tailor2', 'slug' => 'tailor-r2', 'business_type' => 'tailor']);
        app(TenantContext::class)->set($tenant);
        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => '919000001700', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('tailor.fabrics.index'))->assertOk();
        $this->actingAs($owner)->post(route('tailor.fabrics.store'), [
            'name' => 'Cotton', 'qty_meters' => 40, 'rate_per_meter' => 300,
        ])->assertRedirect();
        $this->assertSame(1, Fabric::count());
    }
}
