<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Society\Models\ChargeHead;
use App\Society\Models\Flat;
use App\Society\Services\BillingService;
use App\Society\Services\FlatImportService;
use App\Society\Support\FlatCsv;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocietyModuleTest extends TestCase
{
    use RefreshDatabase;

    private const MONTHS = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];

    private function society(string $name = 'Sai Society'): Tenant
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => strtolower(str_replace(' ', '-', $name)), 'business_type' => 'society']);
        app(TenantContext::class)->set($tenant);

        return $tenant;
    }

    private function importFlats(string $text): array
    {
        $parsed = FlatCsv::parse($text);
        $this->assertSame([], $parsed['errors']);

        return app(FlatImportService::class)->import($parsed['rows']);
    }

    public function test_import_creates_flats_and_members_and_is_repeatable(): void
    {
        $this->society();

        $first = $this->importFlats("A-101, Suresh Patil, 98220 12345, 850\nA-102, Suresh Patil, 98220 12345, 900\nB-201, , , 1050");
        $this->assertSame(['flats_created' => 3, 'flats_updated' => 0, 'members_created' => 1], $first);
        $this->assertSame(1, Party::count());
        $this->assertSame(3, Flat::count());

        $second = $this->importFlats("A-101, Suresh Patil, 98220 12345, 875");
        $this->assertSame(['flats_created' => 0, 'flats_updated' => 1, 'members_created' => 0], $second);
        $this->assertSame(875.0, Flat::where('number', '101')->first()->area_sqft);
    }

    public function test_billing_creates_invoices_once_per_flat_per_period(): void
    {
        $this->society();
        ChargeHead::create(['name' => 'Maintenance', 'calc_type' => 'per_sqft', 'amount_paise' => 350, 'gst_rate' => '0', 'active' => true]);
        ChargeHead::create(['name' => 'Sinking fund', 'calc_type' => 'fixed', 'amount_paise' => 50000, 'gst_rate' => '0', 'active' => true]);
        $this->importFlats("A-101, Suresh Patil, 98220 12345, 850\nA-102, Meera Joshi, 98900 12345, \nA-103, , , 700");

        $billing = app(BillingService::class);
        $r = $billing->generate('2026-12', '2026-12-01', '2026-12-15', self::MONTHS);

        $this->assertSame(2, $r['created']);                 // A-101 and A-102 (fixed charge only)
        $this->assertSame(1, $r['no_member']);               // A-103
        $this->assertSame(['A-102'], $r['missing_area']);
        $this->assertSame(297500 + 50000 + 50000, $r['total_paise']);
        $this->assertSame(2, Invoice::count());

        $again = $billing->generate('2026-12', '2026-12-01', '2026-12-15', self::MONTHS);
        $this->assertSame(0, $again['created']);
        $this->assertSame(2, $again['already_billed']);
        $this->assertSame(2, Invoice::count());

        $next = $billing->generate('2027-01', '2027-01-01', null, self::MONTHS);
        $this->assertSame(2, $next['created']);
    }

    public function test_billing_without_active_charges_is_refused(): void
    {
        $this->society();
        $this->importFlats('A-101, Suresh Patil, 98220 12345, 850');

        $this->expectException(\InvalidArgumentException::class);
        app(BillingService::class)->generate('2026-12', '2026-12-01', null, self::MONTHS);
    }

    public function test_module_is_hidden_from_non_society_tenants_and_isolated_between_societies(): void
    {
        $retail = Tenant::create(['name' => 'Shop', 'slug' => 'shop', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $retail->id, 'name' => 'Owner', 'phone' => '919876543210', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('society.flats.index'))->assertNotFound();

        $a = $this->society('Alpha Society');
        $this->importFlats('A-101, Suresh Patil, 98220 12345, 850');

        $b = Tenant::create(['name' => 'Beta Society', 'slug' => 'beta', 'business_type' => 'society']);
        $userB = User::create(['tenant_id' => $b->id, 'name' => 'Sec', 'phone' => '919876500000', 'password' => 'secret-pass-1']);

        $this->actingAs($userB)->get(route('society.flats.index'))->assertOk()->assertDontSee('Suresh');
    }
}
