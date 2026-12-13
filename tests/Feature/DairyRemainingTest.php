<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Dairy\Services\CollectionService;
use App\Dairy\Services\CycleService;
use App\Dairy\Services\RateChartService;
use App\Dairy\Services\ShareService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DairyRemainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_quality_bonus_in_cycle_net(): void
    {
        $tenant = Tenant::create(['name' => 'Dairy', 'slug' => 'dairy-r', 'business_type' => 'dairy']);
        app(TenantContext::class)->set($tenant);
        $farmer = Party::create(['name' => 'Farmer', 'phone' => '9822012345']);
        \App\Dairy\Models\Farmer::create(['party_id' => $farmer->id, 'code' => 'F1']);
        app(RateChartService::class)->create('2026-12-01', [
            ['fat_min' => 3.0, 'fat_max' => 4.0, 'snf_min' => null, 'snf_max' => null, 'rate' => '30'],
        ]);
        app(CollectionService::class)->record($farmer, '2026-12-02', 'morning', 10, 3.5, 8.5); // ₹300

        $cycle = app(CycleService::class)->closeCycle($farmer, '2026-12-01', '2026-12-10', [
            ['kind' => 'feed', 'label' => 'Feed', 'amount' => 50],
        ], 10); // 10% bonus on ₹300 = ₹30
        $this->assertSame(3000, $cycle->bonus_paise);
        $this->assertSame(28000, $cycle->net_payable_paise); // 300 - 50 + 30
    }

    public function test_share_ledger_balance_and_bank_csv(): void
    {
        $tenant = Tenant::create(['name' => 'Dairy2', 'slug' => 'dairy-r2', 'business_type' => 'dairy']);
        app(TenantContext::class)->set($tenant);
        $farmer = Party::create(['name' => 'Farmer', 'phone' => '9822012345']);
        \App\Dairy\Models\Farmer::create(['party_id' => $farmer->id, 'code' => 'F1']);
        app(RateChartService::class)->create('2026-12-01', [
            ['fat_min' => 3.0, 'fat_max' => 4.0, 'snf_min' => null, 'snf_max' => null, 'rate' => '30'],
        ]);
        app(CollectionService::class)->record($farmer, '2026-12-02', 'morning', 10, 3.5, 8.5);
        $cycle = app(CycleService::class)->closeCycle($farmer, '2026-12-01', '2026-12-10');
        app(CycleService::class)->payCycle($cycle, 300, 'bank', '2026-12-11');

        $shares = app(ShareService::class);
        $shares->record($farmer, 'buy', 5000, '2026-12-01');
        $shares->record($farmer, 'dividend', 250, '2026-12-05');
        $shares->record($farmer, 'withdraw', 1000, '2026-12-06');
        $this->assertSame(425000, $shares->balanceFor($farmer));

        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => '919000002100', 'password' => 'secret-pass-1']);
        $resp = $this->actingAs($owner)->get(route('dairy.bank-export', ['from' => '2026-12-01', 'to' => '2026-12-31']));
        $resp->assertOk();
        $resp->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->actingAs($owner)->get(route('dairy.shares.index'))->assertOk();
    }
}
