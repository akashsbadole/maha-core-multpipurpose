<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Salon\Models\SalonProduct;
use App\Salon\Models\SalonService;
use App\Salon\Services\AppointmentService;
use App\Salon\Services\SettingsService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalonRemainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_line_bills_and_decrements_stock_at_completion(): void
    {
        $tenant = Tenant::create(['name' => 'Salon', 'slug' => 'salon-r', 'business_type' => 'salon']);
        app(TenantContext::class)->set($tenant);
        $party = Party::create(['name' => 'Cust', 'phone' => '9822012345']);
        $service = SalonService::create(['name' => 'Cut', 'duration_minutes' => 30, 'price_paise' => 50000, 'gst_rate' => 0, 'active' => true]);
        $product = SalonProduct::create(['name' => 'Hair Oil', 'price_paise' => 20000, 'gst_rate' => 0, 'qty_in_stock' => 5, 'active' => true]);

        $svc = app(AppointmentService::class);
        $a = $svc->book($party->id, null, today()->toDateString() . ' 10:00:00', [$service->id]);
        $svc->addProductLine($a->id, $product->id, 2);
        $this->assertSame(5.0, (float) $product->fresh()->qty_in_stock); // not yet decremented

        $svc->complete($a->id, 900, 0, 0); // 500 service + 2x200 product
        $this->assertSame(3.0, (float) $product->fresh()->qty_in_stock);
        $this->assertSame(90000, Invoice::first()->total_paise);
    }

    public function test_product_stock_guard(): void
    {
        $tenant = Tenant::create(['name' => 'Salon2', 'slug' => 'salon-r2', 'business_type' => 'salon']);
        app(TenantContext::class)->set($tenant);
        $party = Party::create(['name' => 'Cust', 'phone' => '9822012345']);
        $service = SalonService::create(['name' => 'Cut', 'duration_minutes' => 30, 'price_paise' => 50000, 'gst_rate' => 0, 'active' => true]);
        $product = SalonProduct::create(['name' => 'Gel', 'price_paise' => 10000, 'gst_rate' => 0, 'qty_in_stock' => 1, 'active' => true]);
        $svc = app(AppointmentService::class);
        $a = $svc->book($party->id, null, today()->toDateString() . ' 10:00:00', [$service->id]);
        $this->expectException(\InvalidArgumentException::class);
        $svc->addProductLine($a->id, $product->id, 5);
    }

    public function test_review_link_uses_settings_url(): void
    {
        $tenant = Tenant::create(['name' => 'Salon3', 'slug' => 'salon-r3', 'business_type' => 'salon']);
        app(TenantContext::class)->set($tenant);
        app(SettingsService::class)->update(1, 100, 'https://g.page/review');
        $party = Party::create(['name' => 'Cust', 'phone' => '9822012345']);
        $service = SalonService::create(['name' => 'Cut', 'duration_minutes' => 30, 'price_paise' => 50000, 'gst_rate' => 0, 'active' => true]);
        $svc = app(AppointmentService::class);
        $a = $svc->book($party->id, null, today()->toDateString() . ' 10:00:00', [$service->id]);
        $link = $svc->reviewLink($a->fresh());
        $this->assertNotNull($link);
        $this->assertStringContainsString('g.page', urldecode($link));

        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => '919000001600', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('salon.products.index'))->assertOk();
        $this->actingAs($owner)->get(route('salon.board'))->assertOk();
    }
}
