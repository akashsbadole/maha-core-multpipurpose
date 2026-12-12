<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Explicit opt-in role credentials seeder.
     *
     * This seeder intentionally has NO environment guard: running it is
     * opt-in solely via an explicit invocation, e.g.
     *   php artisan db:seed --class=RoleSeeder --force
     * It is never called from DatabaseSeeder (which stays a production
     * no-op), so a normal `db:seed` will never create these accounts.
     * Idempotent: tenants are keyed by slug and users by stored 91-form
     * phone via updateOrCreate.
     *
     * Seeds 5 demo tenants and 18 users: 2 platform super admins
     * (tenant_id null, land on /admin), and per tenant an owner, a
     * staff member and a read-only viewer — plus one custom-permission
     * demo staff user (Retail Manager, in Demo Retail Store) whose
     * stored permissions are the staff defaults plus settings/summary,
     * computed from the Permissions catalogue so they stay in sync.
     */
    public function run(): void
    {
        $tenantCount = 0;
        $userCount = 0;

        // Platform accounts: no tenant, super_admin role, permissions
        // null (super admins always carry every permission).
        $platformUsers = [
            ['phone' => '919000000900', 'name' => 'Platform Admin', 'password' => 'SuperAdmin@123'],
            ['phone' => '919000000901', 'name' => 'Platform Support', 'password' => 'SupportAdmin@123'],
        ];

        foreach ($platformUsers as $account) {
            User::updateOrCreate(
                ['phone' => $account['phone']],
                [
                    'tenant_id' => null,
                    'name' => $account['name'],
                    'role' => 'super_admin',
                    'password' => $account['password'],
                    'email' => null,
                    'is_active' => true,
                    'permissions' => null,
                ]
            );
            $userCount++;
        }

        $matrix = [
            [
                'name' => 'Demo Retail Store',
                'slug' => 'demo-retail',
                'business_type' => 'retail',
                'owner' => ['phone' => '919000000101', 'name' => 'Retail Owner', 'password' => 'RetailOwner@123'],
                'staff' => ['phone' => '919000000102', 'name' => 'Retail Staff', 'password' => 'RetailStaff@123'],
                'viewer' => ['phone' => '919000000103', 'name' => 'Retail Viewer', 'password' => 'RetailViewer@123'],
            ],
            [
                'name' => 'Demo Housing Society',
                'slug' => 'demo-society',
                'business_type' => 'society',
                'owner' => ['phone' => '919000000201', 'name' => 'Society Owner', 'password' => 'SocietyOwner@123'],
                'staff' => ['phone' => '919000000202', 'name' => 'Society Staff', 'password' => 'SocietyStaff@123'],
                'viewer' => ['phone' => '919000000203', 'name' => 'Society Viewer', 'password' => 'SocietyViewer@123'],
            ],
            [
                'name' => 'Demo Medical Store',
                'slug' => 'demo-pharmacy',
                'business_type' => 'pharmacy',
                'owner' => ['phone' => '919000000301', 'name' => 'Pharmacy Owner', 'password' => 'PharmacyOwner@123'],
                'staff' => ['phone' => '919000000302', 'name' => 'Pharmacy Staff', 'password' => 'PharmacyStaff@123'],
                'viewer' => ['phone' => '919000000303', 'name' => 'Pharmacy Viewer', 'password' => 'PharmacyViewer@123'],
            ],
            [
                'name' => 'Demo Clinic',
                'slug' => 'demo-clinic',
                'business_type' => 'clinic',
                'owner' => ['phone' => '919000000401', 'name' => 'Clinic Owner', 'password' => 'ClinicOwner@123'],
                'staff' => ['phone' => '919000000402', 'name' => 'Clinic Staff', 'password' => 'ClinicStaff@123'],
                'viewer' => ['phone' => '919000000403', 'name' => 'Clinic Viewer', 'password' => 'ClinicViewer@123'],
            ],
            [
                'name' => 'Demo General Business',
                'slug' => 'demo-other',
                'business_type' => 'other',
                'owner' => ['phone' => '919000000501', 'name' => 'General Owner', 'password' => 'OtherOwner@123'],
                'staff' => ['phone' => '919000000502', 'name' => 'General Staff', 'password' => 'OtherStaff@123'],
                'viewer' => ['phone' => '919000000503', 'name' => 'Other Viewer', 'password' => 'OtherViewer@123'],
            ],
        ];

        $retailTenant = null;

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

            if ($row['slug'] === 'demo-retail') {
                $retailTenant = $tenant;
            }

            foreach (['owner', 'staff', 'viewer'] as $role) {
                $account = $row[$role];

                User::updateOrCreate(
                    ['phone' => $account['phone']],
                    [
                        'tenant_id' => $tenant->id,
                        'name' => $account['name'],
                        'role' => $role,
                        'password' => $account['password'],
                        'email' => null,
                        'is_active' => true,
                        'permissions' => null,
                    ]
                );
                $userCount++;
            }
        }

        // Custom-permission demo user: a staff member in Demo Retail
        // Store with an explicit per-user permission set — the staff
        // role defaults plus settings and summary (but NOT staff
        // management). Demonstrates per-user permission assignment:
        // can open Settings + Summary, cannot open Staff.
        if ($retailTenant instanceof Tenant) {
            User::updateOrCreate(
                ['phone' => '919000000104'],
                [
                    'tenant_id' => $retailTenant->id,
                    'name' => 'Retail Manager',
                    'role' => 'staff',
                    'password' => 'RetailManager@123',
                    'email' => null,
                    'is_active' => true,
                    'permissions' => array_values(array_unique(array_merge(
                        Permissions::forRole('staff'),
                        ['reports.summary', 'settings.manage']
                    ))),
                ]
            );
            $userCount++;
        }

        $this->command?->info("RoleSeeder: {$tenantCount} tenants, {$userCount} users seeded (incl. platform admins).");
    }
}
