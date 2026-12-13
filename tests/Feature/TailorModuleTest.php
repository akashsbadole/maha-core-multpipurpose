<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Payable;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LedgerService;
use App\Tailor\Models\Worker;
use App\Tailor\Services\OrderService;
use App\Tailor\Services\ProfileService;
use App\Tailor\Services\WageService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TailorModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $party;
    private Worker $worker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Tailor Shop', 'slug' => 'tailor-shop', 'business_type' => 'tailor']);
        app(TenantContext::class)->set($this->tenant);
        $this->party = Party::create(['name' => 'Customer', 'phone' => '9822012345']);
        $this->worker = Worker::create(['name' => 'Rafiq', 'phone' => '9890012345', 'piece_rate_paise' => 15000]);
    }

    private function makeOrder(array $overrides = [])
    {
        return app(OrderService::class)->create(array_merge([
            'party_id' => $this->party->id,
            'garment_type' => 'blouse',
            'fabric_source' => 'customer',
            'delivery_on' => today()->addDays(3)->toDateString(),
            'worker_id' => $this->worker->id,
            'items' => [['description' => 'Blouse stitching', 'charge' => 800, 'worker_id' => $this->worker->id]],
        ], $overrides));
    }

    public function test_profile_save_and_order_links_it(): void
    {
        app(ProfileService::class)->save($this->party->id, 'blouse', ['bust' => '34', 'waist' => '28', 'bogus' => 'x'], 'Lace sleeves');
        $order = $this->makeOrder();
        $this->assertNotNull($order->profile_id);
        $this->assertSame(['bust' => '34', 'waist' => '28'], $order->profile->fields);
    }

    public function test_advance_applies_at_delivery_with_rush(): void
    {
        $svc = app(OrderService::class);
        $order = $this->makeOrder(['rush_pct' => 10, 'items' => [['description' => 'Blouse', 'charge' => 1000]]]);
        $svc->recordAdvance($order, 400, 'cash');

        $delivered = $svc->deliver($order, 700, 'upi');
        $this->assertSame('delivered', $delivered->status);
        $this->assertSame(110000, $delivered->invoice->total_paise); // 1000 + 10% rush
        $this->assertSame('paid', $delivered->invoice->fresh()->status); // 400 advance + 700 cash
        $this->assertSame(0, app(LedgerService::class)->balance($this->party));
    }

    public function test_alteration_links_original_and_copies_profile(): void
    {
        app(ProfileService::class)->save($this->party->id, 'kurta', ['chest' => '40']);
        $original = $this->makeOrder(['garment_type' => 'kurta']);
        $alt = $this->makeOrder(['garment_type' => 'kurta', 'original_order_id' => $original->id]);
        $this->assertSame($original->id, $alt->original_order_id);
        $this->assertSame($original->profile_id, $alt->profile_id);
    }

    public function test_wages_total_and_payout_settles_payable(): void
    {
        $svc = app(OrderService::class);
        $order = $this->makeOrder();
        $item = $order->items()->first();
        $svc->completeItem($item);

        $totals = app(WageService::class)->totals(today()->toDateString(), today()->toDateString());
        $this->assertSame(15000, $totals[$this->worker->id]['total_paise']);

        app(WageService::class)->payout($this->worker, 150, 'cash');
        $payables = Payable::where('payee_id', $this->worker->id)->get();
        $this->assertCount(1, $payables);
        $this->assertTrue($payables->first()->isSettled());
    }

    public function test_due_and_overdue_lists(): void
    {
        $this->makeOrder(['delivery_on' => today()->subDay()->toDateString()]);
        $this->makeOrder(['delivery_on' => today()->addDays(2)->toDateString()]);
        $svc = app(OrderService::class);
        $this->assertCount(1, $svc->overdue());
        $this->assertCount(1, $svc->dueThisWeek());
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000010', 'password' => 'secret-pass-1']);
        $this->makeOrder();
        $this->actingAs($owner)->get(route('tailor.orders.index'))->assertOk();
        $this->actingAs($owner)->get(route('tailor.profiles.create'))->assertOk();
        $this->actingAs($owner)->get(route('tailor.wages.index'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-t2', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000011', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('tailor.orders.index'))->assertNotFound();
    }

    public function test_cross_tenant_order_404(): void
    {
        $order = $this->makeOrder();
        $other = Tenant::create(['name' => 'Other Tailor', 'slug' => 'other-tailor', 'business_type' => 'tailor']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000012', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('tailor.orders.show', $order))->assertNotFound();
    }

    public function test_ready_whatsapp_link(): void
    {
        $svc = app(OrderService::class);
        $order = $this->makeOrder();
        $svc->setStatus($order, 'ready');
        $link = $svc->readyWhatsAppLink($order);
        $this->assertNotNull($link);
        $this->assertStringStartsWith('https://wa.me/919822012345?', $link);
    }
}
