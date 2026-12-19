<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;

/**
 * Comprehensive demo seeder for local/testing environments.
 *
 * Incremental by default: existing markers are skipped. Pass --reset (via
 * `php artisan demo:seed --reset`) to wipe only demo-* tenants and reseed.
 */
class DemoModuleSeeder extends Seeder
{
    private const MODULES = [
        'retail' => RetailSeeder::class,
        'society' => SocietySeeder::class,
        'pharmacy' => PharmacySeeder::class,
        'clinic' => ClinicSeeder::class,
        'coaching' => CoachingSeeder::class,
        'gym' => GymSeeder::class,
        'events' => EventsSeeder::class,
        'tailor' => TailorSeeder::class,
        'salon' => SalonSeeder::class,
        'agri' => AgriSeeder::class,
        'dairy' => DairySeeder::class,
        'transport' => TransportSeeder::class,
        'builder' => BuilderSeeder::class,
        'photographer' => PhotographerSeeder::class,
        'broker' => BrokerSeeder::class,
        'driving_school' => DrivingSchoolSeeder::class,
    ];

    public function __construct(private readonly bool $reset = false)
    {
    }

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoModuleSeeder only runs in local or testing environments.');

            return;
        }

        $support = app(DemoSeederSupport::class);

        if ($this->reset) {
            $support->resetAll();
            $this->command?->info('Reset demo tenants (demo-*).');
        }

        app(RoleSeeder::class)->run();

        $tenants = Tenant::where('slug', 'like', 'demo-%')->orderBy('id')->get();

        foreach ($tenants as $tenant) {
            $this->command?->info("Seeding {$tenant->slug} ({$tenant->business_type}).");

            app(TenantContext::class)->run($tenant, function () use ($tenant) {
                $this->call(CoreSeeder::class);

                $module = self::MODULES[$tenant->business_type] ?? null;
                if ($module === null) {
                    return;
                }
                if (! class_exists($module)) {
                    $this->command?->warn("Module seeder for {$tenant->business_type} is not implemented yet.");

                    return;
                }

                $this->call($module);
            });
        }

        $this->command?->info('DemoModuleSeeder complete.');
    }
}