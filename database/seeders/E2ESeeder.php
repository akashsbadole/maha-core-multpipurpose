<?php

namespace Database\Seeders;

use App\Models\Party;
use App\Models\Tenant;
use App\Services\InvoiceService;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Playwright-only seed data.
 *
 * Guarded on two levels so it can never seed a real database by accident:
 * the database file must be `e2e.sqlite`, and the environment must be
 * `testing` or `local`. RoleSeeder (explicit opt-in, never called from
 * DatabaseSeeder) provides the canonical credentials matrix this suite
 * logs in with: one owner/staff/viewer per tenant type plus super-admins.
 * See tests/e2e/fixtures.js for the phone/password map.
 */
class E2ESeeder extends Seeder
{
    public function run(): void
    {
        $database = (string) config('database.connections.sqlite.database');

        if (! app()->environment(['testing', 'local']) || ! str_contains($database, 'e2e.sqlite')) {
            $this->command?->warn('E2ESeeder refused: requires APP_ENV=testing|local and DB_DATABASE=.../e2e.sqlite');

            return;
        }

        $this->call(RoleSeeder::class);

        $ctx = app(TenantContext::class);

        // Retail fixtures: one party with an unpaid invoice + one paid-off
        // invoice, so dashboard / PDF / payment flows have stable anchors.
        // Specs still prefer creating uniquely-named entities themselves;
        // these only need to exist (invoice number, PDF download target).
        $retail = Tenant::where('slug', 'demo-retail')->firstOrFail();
        $ctx->run($retail, function () {
            $party = Party::firstOrCreate(
                ['phone' => '919888888888'],
                ['name' => 'E2E Seed Customer', 'phone' => '919888888888']
            );

            if (! $party->invoices()->exists()) {
                app(InvoiceService::class)->create($party, [
                    'issue_date' => now()->subDays(5)->toDateString(),
                    'due_date' => now()->addDays(10)->toDateString(),
                    'lines' => [['description' => 'E2E seeded goods', 'qty' => '2', 'rate' => '100', 'gst_rate' => '0']],
                ]);
            }
        });

        // Agri farmers require an existing party (agri.farmer select is
        // required in the form), so seed one party in the agri tenant.
        $agri = Tenant::where('slug', 'demo-agri')->firstOrFail();
        $ctx->run($agri, function () {
            Party::firstOrCreate(
                ['phone' => '919777777777'],
                ['name' => 'E2E Agri Farmer Party', 'phone' => '919777777777']
            );
        });

        // Throwaway user whose session the logout spec will destroy;
        // it must never share the retail owner's minted session.
        \App\Models\User::updateOrCreate(
            ['phone' => '919000009990'],
            [
                'tenant_id' => $retail->id,
                'name' => 'E2E Logout User',
                'role' => 'owner',
                'password' => 'Logout@1234',
                'email' => null,
                'is_active' => true,
                'permissions' => null,
            ]
        );

        $ctx->forget();

        $this->command?->info('E2ESeeder: RoleSeeder matrix + retail/agri fixtures seeded.');
    }
}
