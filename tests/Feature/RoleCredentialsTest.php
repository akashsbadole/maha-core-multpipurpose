<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Permissions;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RoleCredentialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder())->run();
    }

    private function userByPhone(string $phone): User
    {
        return User::where('phone', $phone)->firstOrFail();
    }

    private function postLogin(string $mobile, string $password): \Illuminate\Testing\TestResponse
    {
        if (Auth::check()) {
            Auth::logout();
        }

        return $this->post('/login', ['phone' => $mobile, 'password' => $password]);
    }

    public function test_seeder_creates_a_tenant_per_module_and_users_for_each_role(): void
    {
        $this->assertSame(count(Tenant::TYPES), Tenant::count());
        $this->assertSame(2 + count(Tenant::TYPES) * 3 + 1, User::count());

        // One demo tenant per module type, each with exactly one owner.
        foreach (Tenant::TYPES as $type) {
            $this->assertDatabaseHas('tenants', ['slug' => 'demo-'.$type, 'business_type' => $type]);
            $tenant = Tenant::where('slug', 'demo-'.$type)->firstOrFail();
            $this->assertSame(1, User::where('tenant_id', $tenant->id)->where('role', 'owner')->count(), "Module {$type} must have exactly one seeded owner.");
        }

        // Platform accounts: no tenant, super_admin, role-default
        // permissions (null), active, email null.
        foreach (['919000000900', '919000000901'] as $phone) {
            $platform = $this->userByPhone($phone);
            $this->assertNull($platform->tenant_id);
            $this->assertSame('super_admin', $platform->role);
            $this->assertNull($platform->permissions);
            $this->assertTrue((bool) $platform->is_active);
            $this->assertNull($platform->email);
        }

        $this->assertSame('Platform Admin', $this->userByPhone('919000000900')->name);
        $this->assertSame('Platform Support', $this->userByPhone('919000000901')->name);

        // Every seeded user is active.
        $this->assertSame(2 + count(Tenant::TYPES) * 3 + 1, User::where('is_active', true)->count());

        // Viewer: tenant set, role defaults (permissions null).
        $retail = Tenant::where('slug', 'demo-retail')->firstOrFail();
        $viewer = $this->userByPhone('919000000103');
        $this->assertSame('viewer', $viewer->role);
        $this->assertSame($retail->id, $viewer->tenant_id);
        $this->assertNull($viewer->permissions);
        $this->assertSame('Retail Viewer', $viewer->name);

        foreach ([
            '919000000203' => 'Society Viewer',
            '919000000303' => 'Pharmacy Viewer',
            '919000000403' => 'Clinic Viewer',
            '919000000503' => 'Other Viewer',
        ] as $phone => $name) {
            $account = $this->userByPhone($phone);
            $this->assertSame($name, $account->name);
            $this->assertSame('viewer', $account->role);
            $this->assertNotNull($account->tenant_id);
            $this->assertNull($account->permissions);
        }

        // Retail Manager: staff role with an explicit permission set —
        // staff defaults plus reports.summary + settings.manage, and
        // crucially NOT staff.manage.
        $manager = $this->userByPhone('919000000104');
        $this->assertSame('Retail Manager', $manager->name);
        $this->assertSame('staff', $manager->role);
        $this->assertSame($retail->id, $manager->tenant_id);
        $this->assertTrue((bool) $manager->is_active);
        $this->assertIsArray($manager->permissions);
        $this->assertEqualsCanonicalizing(
            array_values(array_unique(array_merge(
                Permissions::forRole('staff'),
                ['reports.summary', 'settings.manage']
            ))),
            $manager->permissions
        );
        $this->assertTrue($manager->hasPermission('settings.manage'));
        $this->assertTrue($manager->hasPermission('reports.summary'));
        $this->assertFalse($manager->hasPermission('staff.manage'));
    }

    public function test_each_role_can_login_and_lands_on_correct_dashboard(): void
    {
        // Super admin lands on the platform panel.
        $super = $this->userByPhone('919000000900');
        $this->postLogin('9000000900', 'SuperAdmin@123')
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($super);

        // Tenant owner lands on the tenant dashboard.
        $owner = $this->userByPhone('919000000101');
        $this->postLogin('9000000101', 'RetailOwner@123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);

        // Tenant staff lands on the tenant dashboard.
        $staff = $this->userByPhone('919000000102');
        $this->postLogin('9000000102', 'RetailStaff@123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);

        // Viewer lands on the tenant dashboard.
        $viewer = $this->userByPhone('919000000103');
        $this->postLogin('9000000103', 'RetailViewer@123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($viewer);

        // Custom-permission manager (staff role) lands on the tenant dashboard.
        $manager = $this->userByPhone('919000000104');
        $this->postLogin('9000000104', 'RetailManager@123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($manager);
    }

    public function test_driving_school_owner_credentials_open_the_module(): void
    {
        $owner = $this->userByPhone('919000001801');

        $this->postLogin('9000001801', 'DrivingOwner@123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->get(route('driving-school.index'))->assertOk();
        $this->get(route('driving-school.courses.create'))->assertOk();
    }

    public function test_driving_school_staff_and_viewer_credentials_have_scoped_access(): void
    {
        $staff = $this->userByPhone('919000001802');

        $this->postLogin('9000001802', 'DrivingStaff@123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);
        $this->get(route('dashboard'))->assertRedirect(route('driving-school.index'));
        $this->get(route('driving-school.index'))->assertOk();
        $this->get(route('driving-school.lessons.index'))->assertOk();
        $this->get(route('driving-school.courses.create'))->assertForbidden();
        $this->post(route('driving-school.vehicles.store'), ['registration_number' => 'MH01ZZ9999'])
            ->assertForbidden();
        $this->assertDatabaseMissing('driving_vehicles', ['registration_number' => 'MH01ZZ9999']);

        $viewer = $this->userByPhone('919000001803');

        $this->postLogin('9000001803', 'DrivingViewer@123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($viewer);
        $this->get(route('dashboard'))->assertRedirect(route('driving-school.index'));
        $this->get(route('driving-school.index'))
            ->assertOk()
            ->assertSee(__('driving_school.upcoming_lessons'))
            ->assertSee(route('support.index'), false)
            ->assertDontSee(route('parties.index'), false)
            ->assertDontSee(route('invoices.index'), false)
            ->assertDontSee(route('driving-school.students.index'), false);
        $this->get(route('driving-school.lessons.index'))->assertOk();
        $this->get(route('driving-school.students.index'))->assertForbidden();
        $this->get(route('driving-school.students.create'))->assertForbidden();
        $this->get(route('parties.index'))->assertForbidden();
        $this->get(route('invoices.index'))->assertForbidden();
        $this->get(route('support.index'))->assertOk();
        $this->post(route('driving-school.students.store'), [])->assertForbidden();
    }

    public function test_viewer_cannot_create_a_party(): void
    {
        $viewer = $this->userByPhone('919000000103');

        $this->actingAs($viewer)
            ->get(route('parties.index'))
            ->assertOk();

        $this->actingAs($viewer)
            ->post(route('parties.store'), ['name' => 'Viewer Created Party'])
            ->assertForbidden();

        $this->assertDatabaseMissing('parties', ['name' => 'Viewer Created Party']);
    }

    public function test_manager_can_open_settings_and_summary_but_not_staff(): void
    {
        $manager = $this->userByPhone('919000000104');

        $this->actingAs($manager)
            ->get(route('settings.edit'))
            ->assertOk();

        $this->actingAs($manager)
            ->get(route('summary.index'))
            ->assertOk();

        $this->actingAs($manager)
            ->get(route('staff.index'))
            ->assertForbidden();

        $this->assertTrue($manager->fresh()->hasPermission('settings.manage'));
        $this->assertFalse($manager->fresh()->hasPermission('staff.manage'));
    }

    public function test_default_staff_cannot_open_settings(): void
    {
        $staff = $this->userByPhone('919000000102');

        $this->assertFalse($staff->hasPermission('settings.manage'));

        $this->actingAs($staff)
            ->get(route('settings.edit'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('summary.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('staff.index'))
            ->assertForbidden();
    }

    public function test_owner_cannot_access_admin_users_but_super_admin_can(): void
    {
        $owner = $this->userByPhone('919000000101');
        $super = $this->userByPhone('919000000900');

        $this->actingAs($owner)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($super)
            ->get(route('admin.users.index'))
            ->assertOk();
    }

    public function test_seeder_is_idempotent(): void
    {
        (new RoleSeeder())->run();

        $this->assertSame(count(Tenant::TYPES), Tenant::count());
        $this->assertSame(2 + count(Tenant::TYPES) * 3 + 1, User::count());
        $this->assertSame(1, User::where('phone', '919000000900')->count());
        $this->assertSame(1, User::where('phone', '919000000104')->count());
    }
}
