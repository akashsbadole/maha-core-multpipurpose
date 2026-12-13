<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Agri\Models\FarmerProfile;
use App\Agri\Models\Season;
use App\Agri\Models\Target;
use App\Agri\Services\AdvisoryService;
use App\Agri\Services\PurchaseService;
use App\Agri\Services\TargetService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgriRemainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_target_progress_from_purchases(): void
    {
        $tenant = Tenant::create(['name' => 'Agri', 'slug' => 'agri-r', 'business_type' => 'agri']);
        app(TenantContext::class)->set($tenant);
        $company = Party::create(['name' => 'SeedCo', 'phone' => '9890098900']);
        $season = Season::create(['name' => 'Kharif', 'year_label' => '2026', 'starts_on' => '2026-06-01', 'ends_on' => '2026-10-31']);

        app(PurchaseService::class)->record($company, [
            'name' => 'Maize Seed', 'category' => 'seed', 'batch_no' => 'B1', 'gst_rate' => '0', 'rate' => '500',
        ], 40, 'INV-1', '2026-07-01');

        $target = Target::create([
            'company_party_id' => $company->id, 'season_id' => $season->id, 'category' => 'seed',
            'target_qty' => 100, 'target_amount_paise' => 4000000,
        ]);
        $progress = app(TargetService::class)->progress($target);
        $this->assertSame(40.0, $progress['qty']);
        $this->assertSame(40.0, $progress['qty_pct']);
        $this->assertSame(2000000, $progress['amount_paise']);
        $this->assertSame(50.0, $progress['amount_pct']);
    }

    public function test_advisory_recipients_filtered_by_village(): void
    {
        $tenant = Tenant::create(['name' => 'Agri2', 'slug' => 'agri-r2', 'business_type' => 'agri']);
        app(TenantContext::class)->set($tenant);
        $f1 = Party::create(['name' => 'F1', 'phone' => '9822012345']);
        $f2 = Party::create(['name' => 'F2', 'phone' => '9890098900']);
        FarmerProfile::create(['party_id' => $f1->id, 'village' => 'Rampur']);
        FarmerProfile::create(['party_id' => $f2->id, 'village' => 'Shirwal']);

        $advisory = \App\Agri\Models\Advisory::create([
            'title' => 'Spray advice', 'body' => 'Spray neem oil this week', 'on_date' => today()->toDateString(), 'village' => 'Rampur',
        ]);
        $recipients = app(AdvisoryService::class)->recipients($advisory);
        $this->assertCount(1, $recipients);
        $this->assertSame($f1->id, $recipients[0]['farmer']->id);
        $this->assertNotNull($recipients[0]['link']);

        $owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'phone' => '919000002000', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('agri.targets.index'))->assertOk();
        $this->actingAs($owner)->get(route('agri.advisories.index'))->assertOk();
        $this->actingAs($owner)->get(route('agri.advisories.show', $advisory))->assertOk();
    }
}
