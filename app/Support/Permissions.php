<?php

namespace App\Support;

final class Permissions
{
    /**
     * @return array<string, array<string, string>>
     */
    public static function catalogue(): array
    {
        return [
            'Business' => [
                'parties.view' => 'View customers',
                'parties.create' => 'Create customers',
                'parties.edit' => 'Edit customers',
                'parties.delete' => 'Delete customers',
                'invoices.view' => 'View invoices',
                'invoices.create' => 'Create invoices',
                'invoices.edit' => 'Edit invoices',
                'invoices.void' => 'Void invoices',
                'payments.view' => 'View payments',
                'payments.create' => 'Record payments',
                'payments.edit' => 'Edit payments',
                'payments.delete' => 'Delete payments',
                'reminders.manage' => 'Send reminders',
                'pdf.share' => 'Share PDF / bill',
                'reports.summary' => 'View summary report',
                'settings.manage' => 'Manage business settings',
                'support.use' => 'Use support center',
                'catalogue.manage' => 'Manage catalogue',
                'staff.manage' => 'Manage staff logins',
            ],
            'Modules' => [
                'society.manage' => 'Manage society module',
                'pharmacy.manage' => 'Manage pharmacy module',
                'retail.manage' => 'Manage retail module',
                'clinic.manage' => 'Manage clinic module',
                'coaching.manage' => 'Manage coaching module',
                'gym.manage' => 'Manage gym module',
                'events.manage' => 'Manage events module',
                'tailor.manage' => 'Manage tailor module',
                'salon.manage' => 'Manage salon module',
                'agri.manage' => 'Manage agri module',
                'dairy.manage' => 'Manage dairy module',
                'transport.manage' => 'Manage transport module',
                'builder.manage' => 'Manage builder module',
                'photographer.manage' => 'Manage photographer module',
                'broker.manage' => 'Manage broker module',
                'driving_school.view' => 'View driving school pages',
                'driving_school.operate' => 'Run driving school students, lessons and attendance',
                'driving_school.manage' => 'Manage driving school courses, instructors and vehicles',
            ],
            'Platform' => [
                'platform.dashboard' => 'Platform dashboard',
                'platform.users.manage' => 'Manage platform users',
                'platform.tenants.manage' => 'Manage tenants',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        $keys = [];

        foreach (self::catalogue() as $group) {
            $keys = array_merge($keys, array_keys($group));
        }

        return $keys;
    }

    /**
     * @return array<int, string>
     */
    public static function forRole(?string $role): array
    {
        return match ($role) {
            'super_admin' => self::all(),
            'owner' => self::tenantModuleKeys(),
            'staff' => array_values(array_diff(
                self::tenantModuleKeys(),
                ['settings.manage', 'staff.manage', 'reports.summary', 'driving_school.manage']
            )),
            'accountant' => [
                'parties.view', 'parties.create', 'parties.edit',
                'invoices.view', 'invoices.create', 'invoices.edit',
                'payments.view', 'payments.create', 'payments.edit',
                'reminders.manage', 'pdf.share', 'reports.summary', 'support.use',
            ],
            'viewer' => ['parties.view', 'invoices.view', 'payments.view', 'support.use', 'driving_school.view'],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function roles(): array
    {
        return [
            'super_admin' => 'Super admin',
            'owner' => 'Owner',
            'staff' => 'Staff',
            'accountant' => 'Accountant',
            'viewer' => 'Viewer',
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function tenantModuleKeys(): array
    {
        $catalogue = self::catalogue();

        return array_merge(
            array_keys($catalogue['Business']),
            array_keys($catalogue['Modules'])
        );
    }
}
