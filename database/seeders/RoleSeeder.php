<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Explicit opt-in role credentials seeder.
     *
     * This seeder intentionally has NO environment guard: running it is
     * opt-in solely via an explicit invocation, e.g.
     *   php artisan db:seed --class=RoleSeeder --force
     * It is not called from DatabaseSeeder, so a normal `db:seed` will
     * never create these accounts. Idempotent: tenants are keyed by
     * slug and users by stored 91-form phone via updateOrCreate.
     */
    public function run(): void
    {
        $matrix = [
            [
                'name' => 'Demo Retail Store',
                'slug' => 'demo-retail',
                'business_type' => 'retail',
                'owner' => ['phone' => '919000000101', 'name' => 'Retail Owner', 'password' => 'RetailOwner@123'],
                'staff' => ['phone' => '919000000102', 'name' => 'Retail Staff', 'password' => 'RetailStaff@123'],
            ],
            [
                'name' => 'Demo Housing Society',
                'slug' => 'demo-society',
                'business_type' => 'society',
                'owner' => ['phone' => '919000000201', 'name' => 'Society Owner', 'password' => 'SocietyOwner@123'],
                'staff' => ['phone' => '919000000202', 'name' => 'Society Staff', 'password' => 'SocietyStaff@123'],
            ],
            [
                'name' => 'Demo Medical Store',
                'slug' => 'demo-pharmacy',
                'business_type' => 'pharmacy',
                'owner' => ['phone' => '919000000301', 'name' => 'Pharmacy Owner', 'password' => 'PharmacyOwner@123'],
                'staff' => ['phone' => '919000000302', 'name' => 'Pharmacy Staff', 'password' => 'PharmacyStaff@123'],
            ],
            [
                'name' => 'Demo Clinic',
                'slug' => 'demo-clinic',
                'business_type' => 'clinic',
                'owner' => ['phone' => '919000000401', 'name' => 'Clinic Owner', 'password' => 'ClinicOwner@123'],
                'staff' => ['phone' => '919000000402', 'name' => 'Clinic Staff', 'password' => 'ClinicStaff@123'],
            ],
            [
                'name' => 'Demo General Business',
                'slug' => 'demo-other',
                'business_type' => 'other',
                'owner' => ['phone' => '919000000501', 'name' => 'General Owner', 'password' => 'OtherOwner@123'],
                'staff' => ['phone' => '919000000502', 'name' => 'General Staff', 'password' => 'OtherStaff@123'],
            ],
        ];

        $tenantCount = 0;
        $userCount = 0;

        foreach ($matrix as $row) {
            $tenant = Tenant::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'business_type' => $row['business_type'],
                    'phone' => $row['owner']['phone'],
                    'trial_ends_at' => now()->addDays(30),
                ]
            );
            $tenantCount++;

            foreach (['owner', 'staff'] as $role) {
                $account = $row[$role];

                User::updateOrCreate(
                    ['phone' => $account['phone']],
                    [
                        'tenant_id' => $tenant->id,
                        'name' => $account['name'],
                        'role' => $role,
                        'password' => $account['password'],
                        'email' => null,
                    ]
                );
                $userCount++;
            }
        }

        $this->command?->info("RoleSeeder: {$tenantCount} tenants, {$userCount} users seeded.");
    }
}
