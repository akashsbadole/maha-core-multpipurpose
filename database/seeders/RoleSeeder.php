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
     * Seeds one demo tenant per Tenant::TYPES module and three users per tenant, plus 2 platform super admins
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

        // Phone groups are spaced by 100 (…0101 owner, …0102 staff, …0103 viewer).
        // The 9xx group is skipped: 919000000900/901 belong to the platform admins above.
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
            [
                'name' => 'Demo Coaching Classes',
                'slug' => 'demo-coaching',
                'business_type' => 'coaching',
                'owner' => ['phone' => '919000000601', 'name' => 'Coaching Owner', 'password' => 'CoachingOwner@123'],
                'staff' => ['phone' => '919000000602', 'name' => 'Coaching Staff', 'password' => 'CoachingStaff@123'],
                'viewer' => ['phone' => '919000000603', 'name' => 'Coaching Viewer', 'password' => 'CoachingViewer@123'],
            ],
            [
                'name' => 'Demo Gym & Yoga',
                'slug' => 'demo-gym',
                'business_type' => 'gym',
                'owner' => ['phone' => '919000000701', 'name' => 'Gym Owner', 'password' => 'GymOwner@123'],
                'staff' => ['phone' => '919000000702', 'name' => 'Gym Staff', 'password' => 'GymStaff@123'],
                'viewer' => ['phone' => '919000000703', 'name' => 'Gym Viewer', 'password' => 'GymViewer@123'],
            ],
            [
                'name' => 'Demo Wedding Hall & Events',
                'slug' => 'demo-events',
                'business_type' => 'events',
                'owner' => ['phone' => '919000000801', 'name' => 'Events Owner', 'password' => 'EventsOwner@123'],
                'staff' => ['phone' => '919000000802', 'name' => 'Events Staff', 'password' => 'EventsStaff@123'],
                'viewer' => ['phone' => '919000000803', 'name' => 'Events Viewer', 'password' => 'EventsViewer@123'],
            ],
            [
                'name' => 'Demo Tailor & Boutique',
                'slug' => 'demo-tailor',
                'business_type' => 'tailor',
                'owner' => ['phone' => '919000001001', 'name' => 'Tailor Owner', 'password' => 'TailorOwner@123'],
                'staff' => ['phone' => '919000001002', 'name' => 'Tailor Staff', 'password' => 'TailorStaff@123'],
                'viewer' => ['phone' => '919000001003', 'name' => 'Tailor Viewer', 'password' => 'TailorViewer@123'],
            ],
            [
                'name' => 'Demo Salon & Services',
                'slug' => 'demo-salon',
                'business_type' => 'salon',
                'owner' => ['phone' => '919000001101', 'name' => 'Salon Owner', 'password' => 'SalonOwner@123'],
                'staff' => ['phone' => '919000001102', 'name' => 'Salon Staff', 'password' => 'SalonStaff@123'],
                'viewer' => ['phone' => '919000001103', 'name' => 'Salon Viewer', 'password' => 'SalonViewer@123'],
            ],
            [
                'name' => 'Demo Agri Input Dealer',
                'slug' => 'demo-agri',
                'business_type' => 'agri',
                'owner' => ['phone' => '919000001201', 'name' => 'Agri Owner', 'password' => 'AgriOwner@123'],
                'staff' => ['phone' => '919000001202', 'name' => 'Agri Staff', 'password' => 'AgriStaff@123'],
                'viewer' => ['phone' => '919000001203', 'name' => 'Agri Viewer', 'password' => 'AgriViewer@123'],
            ],
            [
                'name' => 'Demo Dairy & Produce Trader',
                'slug' => 'demo-dairy',
                'business_type' => 'dairy',
                'owner' => ['phone' => '919000001301', 'name' => 'Dairy Owner', 'password' => 'DairyOwner@123'],
                'staff' => ['phone' => '919000001302', 'name' => 'Dairy Staff', 'password' => 'DairyStaff@123'],
                'viewer' => ['phone' => '919000001303', 'name' => 'Dairy Viewer', 'password' => 'DairyViewer@123'],
            ],
            [
                'name' => 'Demo Small Transport',
                'slug' => 'demo-transport',
                'business_type' => 'transport',
                'owner' => ['phone' => '919000001401', 'name' => 'Transport Owner', 'password' => 'TransportOwner@123'],
                'staff' => ['phone' => '919000001402', 'name' => 'Transport Staff', 'password' => 'TransportStaff@123'],
                'viewer' => ['phone' => '919000001403', 'name' => 'Transport Viewer', 'password' => 'TransportViewer@123'],
            ],
            [
                'name' => 'Demo Builder & Contractor',
                'slug' => 'demo-builder',
                'business_type' => 'builder',
                'owner' => ['phone' => '919000001501', 'name' => 'Builder Owner', 'password' => 'BuilderOwner@123'],
                'staff' => ['phone' => '919000001502', 'name' => 'Builder Staff', 'password' => 'BuilderStaff@123'],
                'viewer' => ['phone' => '919000001503', 'name' => 'Builder Viewer', 'password' => 'BuilderViewer@123'],
            ],
            [
                'name' => 'Demo Photo Studio',
                'slug' => 'demo-photographer',
                'business_type' => 'photographer',
                'owner' => ['phone' => '919000001601', 'name' => 'Photographer Owner', 'password' => 'PhotographerOwner@123'],
                'staff' => ['phone' => '919000001602', 'name' => 'Photographer Staff', 'password' => 'PhotographerStaff@123'],
                'viewer' => ['phone' => '919000001603', 'name' => 'Photographer Viewer', 'password' => 'PhotographerViewer@123'],
            ],
            [
                'name' => 'Demo Property Broker',
                'slug' => 'demo-broker',
                'business_type' => 'broker',
                'owner' => ['phone' => '919000001701', 'name' => 'Broker Owner', 'password' => 'BrokerOwner@123'],
                'staff' => ['phone' => '919000001702', 'name' => 'Broker Staff', 'password' => 'BrokerStaff@123'],
                'viewer' => ['phone' => '919000001703', 'name' => 'Broker Viewer', 'password' => 'BrokerViewer@123'],
            ],
            [
                'name' => 'Demo Driving School',
                'slug' => 'demo-driving_school',
                'business_type' => 'driving_school',
                'owner' => ['phone' => '919000001801', 'name' => 'Driving School Owner', 'password' => 'DrivingOwner@123'],
                'staff' => ['phone' => '919000001802', 'name' => 'Driving School Staff', 'password' => 'DrivingStaff@123'],
                'viewer' => ['phone' => '919000001803', 'name' => 'Driving School Viewer', 'password' => 'DrivingViewer@123'],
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
