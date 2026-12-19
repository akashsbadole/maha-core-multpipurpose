<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Permissions;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private int $nextPhoneNumber = 9800000000;

    private int $tenantSequence = 0;

    // ---------------------------------------------------------------- helpers

    private function nextPhone(): string
    {
        return '91' . ($this->nextPhoneNumber++);
    }

    private function makeTenant(string $name = 'Test Shop', string $businessType = 'retail', array $attributes = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name) . '-' . (++$this->tenantSequence) . '-' . Str::lower(Str::random(4)),
            'business_type' => $businessType,
        ], $attributes));
    }

    private function makeUser(?Tenant $tenant, string $role = 'staff', string $name = 'Test User', ?string $phone = null, string $password = 'secret-pass-1', array $attributes = []): User
    {
        return User::create(array_merge([
            'tenant_id' => $tenant?->id,
            'name' => $name,
            'phone' => $phone ?? $this->nextPhone(),
            'role' => $role,
            'password' => $password,
            'is_active' => true,
        ], $attributes));
    }

    /** @return array{0: Tenant, 1: User} */
    private function makeTenantWithOwner(string $name = 'Test Shop', string $businessType = 'retail', string $ownerName = 'Tenant Owner', ?string $ownerPhone = null, string $ownerPassword = 'secret-pass-1', array $tenantAttributes = []): array
    {
        $tenant = $this->makeTenant($name, $businessType, $tenantAttributes);
        $owner = $this->makeUser($tenant, 'owner', $ownerName, $ownerPhone, $ownerPassword);

        return [$tenant, $owner];
    }

    private function makeSuperAdmin(string $name = 'Platform Super', ?string $phone = null, string $password = 'super-pass-1', array $attributes = []): User
    {
        return $this->makeUser(null, 'super_admin', $name, $phone, $password, $attributes);
    }

    /** @return array<string, mixed> */
    private function userPayload(array $overrides = []): array
    {
        $role = (string) ($overrides['role'] ?? 'staff');

        return array_merge([
            'name' => 'Created User',
            'phone' => $this->nextPhone(),
            'email' => null,
            'role' => $role,
            'tenant_id' => null,
            'is_active' => '1',
            'password' => 'created-pass-1',
            'password_confirmation' => 'created-pass-1',
            'permissions_submitted' => '1',
            'permissions' => Permissions::forRole($role),
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function updatePayload(User $user, array $overrides = []): array
    {
        $role = (string) ($overrides['role'] ?? $user->role);

        return array_merge([
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'role' => $role,
            'tenant_id' => $user->tenant_id,
            'is_active' => $user->is_active ? '1' : '0',
            'password' => '',
            'password_confirmation' => '',
            'permissions_submitted' => '1',
            'permissions' => $user->effectivePermissions(),
        ], $overrides);
    }

    private function userByPhone(string $phone): User
    {
        return User::where('phone', $phone)->firstOrFail();
    }

    private function postLogin(string $phone, string $password): \Illuminate\Testing\TestResponse
    {
        if (Auth::check()) {
            Auth::logout();
        }

        return $this->post('/login', ['phone' => $phone, 'password' => $password]);
    }

    private function logoutSuperAdmin(): void
    {
        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @return array{0: Party, 1: Invoice} */
    private function createPartyAndInvoice(Tenant $tenant, string $partyName = 'Fixture Party'): array
    {
        return app(TenantContext::class)->run($tenant, function () use ($partyName) {
            $party = Party::create(['name' => $partyName]);
            $invoice = Invoice::create([
                'party_id' => $party->id,
                'number' => 'INV/TEST/0001',
                'issue_date' => today()->toDateString(),
                'subtotal_paise' => 10000,
                'tax_paise' => 0,
                'total_paise' => 10000,
                'paid_paise' => 0,
                'status' => Invoice::STATUS_UNPAID,
            ]);

            return [$party, $invoice];
        });
    }

    // ------------------------------------------------------------ access control

    public function test_guest_is_redirected_to_login_from_admin_pages(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.tenants.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tenant_owner_staff_and_viewer_cannot_access_admin_users(): void
    {
        [$tenant, $owner] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Tenant Staff');
        $viewer = $this->makeUser($tenant, 'viewer', 'Tenant Viewer');

        foreach ([$owner, $staff, $viewer] as $user) {
            $this->actingAs($user)
                ->get(route('admin.users.index'))
                ->assertForbidden();
        }
    }

    public function test_super_admin_can_login_and_see_admin_dashboard(): void
    {
        [$tenant, $owner] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Dashboard Staff');
        $super = $this->makeSuperAdmin();

        $this->postLogin($super->phone, 'super-pass-1')
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($super);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSee(__('admin.total_tenants'))
            ->assertSee(__('admin.active_tenants'))
            ->assertSee(__('admin.total_users'))
            ->assertSee(__('admin.active_users'))
            ->assertViewHas('total_tenants', 1)
            ->assertViewHas('active_tenants', 1)
            ->assertViewHas('total_users', 3)
            ->assertViewHas('super_admins', 1);

        $this->get(route('home'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('landing.public'))->assertOk();
    }

    public function test_admin_dashboard_counts_reflect_seeded_fixtures(): void
    {
        [$retail, $retailOwner] = $this->makeTenantWithOwner('Retail Fixture', 'retail', 'Retail Owner');
        $this->makeUser($retail, 'staff', 'Retail Staff');
        [$pharmacy, $pharmacyOwner] = $this->makeTenantWithOwner('Pharmacy Fixture', 'pharmacy', 'Pharmacy Owner');
        $super = $this->makeSuperAdmin();

        // 2 tenants, 4 users (super + 2 owners + 1 staff) before the request.
        $this->actingAs($super)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(__('admin.total_tenants'))
            ->assertSee(__('admin.total_users'))
            ->assertSee(__('messages.type_retail'))
            ->assertSee(__('messages.type_pharmacy'))
            ->assertViewHas('total_tenants', 2)
            ->assertViewHas('total_users', 4)
            ->assertViewHas('users_by_role.owner', 2)
            ->assertViewHas('users_by_role.staff', 1)
            ->assertViewHas('users_by_role.super_admin', 1)
            ->assertViewHas('tenants_by_type.retail', 1)
            ->assertViewHas('tenants_by_type.pharmacy', 1);
    }

    public function test_inactive_user_login_is_rejected(): void
    {
        [$tenant] = $this->makeTenantWithOwner();
        $inactive = $this->makeUser($tenant, 'staff', 'Inactive Staff', null, 'secret-pass-1', ['is_active' => false]);

        $this->postLogin($inactive->phone, 'secret-pass-1')
            ->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_user_of_inactive_tenant_can_login_but_dashboard_is_forbidden(): void
    {
        [, $owner] = $this->makeTenantWithOwner('Dormant Shop', 'retail', 'Dormant Owner', null, 'secret-pass-1', ['is_active' => false]);

        $this->postLogin($owner->phone, 'secret-pass-1')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);

        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_deactivated_super_admin_cannot_login(): void
    {
        $actor = $this->makeSuperAdmin('Acting Super');
        $other = $this->makeSuperAdmin('Other Super');

        $this->actingAs($actor)
            ->from(route('admin.users.show', $other))
            ->post(route('admin.users.toggle-active', $other))
            ->assertSessionHas('status');
        $this->assertFalse((bool) $other->fresh()->is_active);

        $this->logoutSuperAdmin();

        $this->postLogin($other->phone, 'super-pass-1')
            ->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    // --------------------------------------------------------------- users index

    public function test_admin_users_search_by_name(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $this->makeUser($tenant, 'staff', 'Zephyr Sharma');
        $this->makeUser($tenant, 'staff', 'Marigold Verma');

        $this->actingAs($super)
            ->get(route('admin.users.index', ['q' => 'Zephyr']))
            ->assertOk()
            ->assertSee('Zephyr Sharma')
            ->assertDontSee('Marigold Verma');
    }

    public function test_admin_users_search_by_phone_fragment(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $this->makeUser($tenant, 'staff', 'Phone Target', '919876543777');
        $this->makeUser($tenant, 'staff', 'Phone Other', '919800001111');

        $this->actingAs($super)
            ->get(route('admin.users.index', ['q' => '543777']))
            ->assertOk()
            ->assertSee('Phone Target')
            ->assertSee('+919876543777')
            ->assertDontSee('Phone Other');
    }

    public function test_admin_users_search_by_tenant_name(): void
    {
        $super = $this->makeSuperAdmin();
        [$zephyrTenant] = $this->makeTenantWithOwner('Zephyr Traders');
        $this->makeUser($zephyrTenant, 'staff', 'Alpha Tenant User');
        [$marigoldTenant] = $this->makeTenantWithOwner('Marigold Supplies');
        $this->makeUser($marigoldTenant, 'staff', 'Beta Tenant User');

        // Assert on user names: tenant names also appear in the filter dropdown.
        $this->actingAs($super)
            ->get(route('admin.users.index', ['q' => 'Zephyr Traders']))
            ->assertOk()
            ->assertSee('Alpha Tenant User')
            ->assertDontSee('Beta Tenant User');
    }

    public function test_admin_users_filter_by_role(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $this->makeUser($tenant, 'staff', 'Role Staff Person');
        $this->makeUser($tenant, 'viewer', 'Role Viewer Person');

        $this->actingAs($super)
            ->get(route('admin.users.index', ['role' => 'staff']))
            ->assertOk()
            ->assertSee('Role Staff Person')
            ->assertDontSee('Role Viewer Person');
    }

    public function test_admin_users_filter_by_status_inactive(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $this->makeUser($tenant, 'staff', 'Inactive Ivan', null, 'secret-pass-1', ['is_active' => false]);
        $this->makeUser($tenant, 'staff', 'Active Anna');

        $this->actingAs($super)
            ->get(route('admin.users.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Inactive Ivan')
            ->assertDontSee('Active Anna');
    }

    public function test_admin_users_filter_by_business_type(): void
    {
        $super = $this->makeSuperAdmin();
        [$retail] = $this->makeTenantWithOwner('Retail Only Shop', 'retail');
        $this->makeUser($retail, 'staff', 'Retail Rina');
        [$pharmacy] = $this->makeTenantWithOwner('Pharmacy Only Shop', 'pharmacy');
        $this->makeUser($pharmacy, 'staff', 'Pharmacy Farid');

        $this->actingAs($super)
            ->get(route('admin.users.index', ['business_type' => 'pharmacy']))
            ->assertOk()
            ->assertSee('Pharmacy Farid')
            ->assertDontSee('Retail Rina');
    }

    public function test_admin_users_pagination_links_when_more_than_twenty_users(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner('Pagination Shop', 'retail', 'Owner');

        for ($i = 1; $i <= 21; $i++) {
            $this->makeUser($tenant, 'staff', sprintf('Pagination Staff %02d', $i));
        }

        // 21 staff + owner + super = 23 users, page size 20.
        $this->actingAs($super)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('page=2', false);

        $this->get(route('admin.users.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Pagination Staff 21')
            ->assertDontSee('Pagination Staff 01');
    }

    // --------------------------------------------------------------- users create

    public function test_admin_can_create_staff_in_existing_tenant_with_normalized_phone(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();

        $this->actingAs($super)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'Created Staff',
                'phone' => '+91 98220 11111',
                'role' => 'staff',
                'tenant_id' => $tenant->id,
                'permissions' => Permissions::forRole('staff'),
            ]))
            ->assertSessionHasNoErrors();

        $created = $this->userByPhone('919822011111');
        $this->assertSame('staff', $created->role);
        $this->assertSame($tenant->id, $created->tenant_id);
        $this->assertTrue((bool) $created->is_active);
        $this->assertDatabaseHas('users', [
            'phone' => '919822011111',
            'role' => 'staff',
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_created_viewer_gets_default_permissions(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();

        $this->actingAs($super)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'Created Viewer',
                'phone' => '+91 98220 22222',
                'role' => 'viewer',
                'tenant_id' => $tenant->id,
                'permissions' => Permissions::forRole('viewer'),
            ]))
            ->assertSessionHasNoErrors();

        $viewer = $this->userByPhone('919822022222');
        $this->assertTrue($viewer->hasPermission('parties.view'));
        $this->assertFalse($viewer->hasPermission('parties.create'));
        $this->assertFalse($viewer->hasPermission('settings.manage'));
        $this->assertEqualsCanonicalizing(Permissions::forRole('viewer'), $viewer->effectivePermissions());
    }

    public function test_admin_can_create_super_admin_with_tenant_ignored(): void
    {
        $actor = $this->makeSuperAdmin('Acting Super');
        [$tenant] = $this->makeTenantWithOwner();

        $this->actingAs($actor)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'Created Super',
                'phone' => '98111 44444',
                'role' => 'super_admin',
                'tenant_id' => $tenant->id,
                'permissions' => Permissions::forRole('super_admin'),
            ]))
            ->assertSessionHasNoErrors();

        $created = $this->userByPhone('919811144444');
        $this->assertSame('super_admin', $created->role);
        $this->assertNull($created->tenant_id);
        $this->assertTrue((bool) $created->is_active);

        $this->actingAs($created)
            ->get(route('admin.users.index'))
            ->assertOk();
    }

    public function test_admin_user_create_rejects_duplicate_phone(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner('Duplicate Shop', 'retail', 'Duplicate Owner', '919822033333');
        $before = User::count();

        $this->actingAs($super)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'Duplicate Person',
                'phone' => '09822033333',
                'role' => 'staff',
                'tenant_id' => $tenant->id,
            ]))
            ->assertSessionHasErrors('phone');

        $this->assertSame($before, User::count());
        $this->assertDatabaseMissing('users', ['name' => 'Duplicate Person']);
    }

    public function test_admin_user_create_rejects_invalid_phone(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $before = User::count();

        $this->actingAs($super)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'Invalid Phone Person',
                'phone' => '1234567890',
                'role' => 'staff',
                'tenant_id' => $tenant->id,
            ]))
            ->assertSessionHasErrors('phone');

        $this->assertSame($before, User::count());
    }

    public function test_admin_can_create_owner_for_tenant_without_owner(): void
    {
        $super = $this->makeSuperAdmin();
        $tenant = $this->makeTenant('Ownerless Shop');

        $this->actingAs($super)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'First Owner',
                'role' => 'owner',
                'tenant_id' => $tenant->id,
                'permissions' => Permissions::forRole('owner'),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::where('tenant_id', $tenant->id)->where('role', 'owner')->count());
        $this->assertDatabaseHas('users', ['name' => 'First Owner', 'role' => 'owner', 'tenant_id' => $tenant->id]);
    }

    public function test_admin_creating_owner_transfers_ownership_from_previous_owner(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant, $oldOwner] = $this->makeTenantWithOwner('Transfer Shop');

        $this->actingAs($super)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'New Owner Person',
                'role' => 'owner',
                'tenant_id' => $tenant->id,
                'permissions' => Permissions::forRole('owner'),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('staff', $oldOwner->fresh()->role);
        $this->assertSame(1, User::where('tenant_id', $tenant->id)->where('role', 'owner')->count());
        $this->assertDatabaseHas('users', ['name' => 'New Owner Person', 'role' => 'owner', 'tenant_id' => $tenant->id]);
    }

    public function test_admin_created_staff_permissions_subset_is_stored(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $permissions = array_values(array_diff(Permissions::forRole('staff'), ['invoices.create']));

        $this->actingAs($super)
            ->post(route('admin.users.store'), $this->userPayload([
                'name' => 'Subset Staff',
                'role' => 'staff',
                'tenant_id' => $tenant->id,
                'permissions' => $permissions,
            ]))
            ->assertSessionHasNoErrors();

        $staff = User::where('name', 'Subset Staff')->firstOrFail();
        $this->assertFalse($staff->hasPermission('invoices.create'));
        $this->assertTrue($staff->hasPermission('parties.create'));
        $this->assertEqualsCanonicalizing($permissions, $staff->effectivePermissions());
    }

    // --------------------------------------------------------------- users edit

    public function test_admin_can_update_user_name_phone_and_email(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Old Name');

        $this->actingAs($super)
            ->put(route('admin.users.update', $staff), $this->updatePayload($staff, [
                'name' => 'Renamed Staff',
                'phone' => '98111 66666',
                'email' => 'renamed@example.com',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.show', $staff));

        $fresh = $staff->fresh();
        $this->assertSame('Renamed Staff', $fresh->name);
        $this->assertSame('919811166666', $fresh->phone);
        $this->assertSame('renamed@example.com', $fresh->email);
    }

    public function test_role_change_to_viewer_with_submitted_defaults_applies_them(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Soon Viewer');

        $this->actingAs($super)
            ->put(route('admin.users.update', $staff), $this->updatePayload($staff, [
                'role' => 'viewer',
                'permissions' => Permissions::forRole('viewer'),
            ]))
            ->assertSessionHasNoErrors();

        $fresh = $staff->fresh();
        $this->assertSame('viewer', $fresh->role);
        $this->assertEqualsCanonicalizing(Permissions::forRole('viewer'), $fresh->effectivePermissions());
        $this->assertTrue($fresh->hasPermission('parties.view'));
        $this->assertFalse($fresh->hasPermission('parties.create'));
    }

    public function test_submitting_empty_permissions_removes_all_and_blocks_party_creation(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'No Permissions Staff');

        $this->actingAs($super)
            ->put(route('admin.users.update', $staff), $this->updatePayload($staff, [
                'permissions' => [],
            ]))
            ->assertSessionHasNoErrors();

        $fresh = $staff->fresh();
        $this->assertSame([], $fresh->effectivePermissions());
        $this->assertFalse($fresh->hasPermission('parties.create'));

        $this->actingAs($fresh)
            ->post(route('parties.store'), ['name' => 'Should Not Be Created'])
            ->assertForbidden();
        $this->assertDatabaseMissing('parties', ['name' => 'Should Not Be Created']);
    }

    public function test_blank_password_on_update_keeps_old_password(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Keep Password Staff', null, 'staff-pass-1');

        $this->actingAs($super)
            ->put(route('admin.users.update', $staff), $this->updatePayload($staff, [
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('staff-pass-1', $staff->fresh()->password));

        $this->logoutSuperAdmin();
        $this->postLogin($staff->phone, 'staff-pass-1')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_filled_password_on_update_changes_password(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Change Password Staff', null, 'staff-pass-1');

        $this->actingAs($super)
            ->put(route('admin.users.update', $staff), $this->updatePayload($staff, [
                'password' => 'brand-new-pass-1',
                'password_confirmation' => 'brand-new-pass-1',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-pass-1', $staff->fresh()->password));
        $this->assertFalse(Hash::check('staff-pass-1', $staff->fresh()->password));

        $this->logoutSuperAdmin();

        $this->postLogin($staff->phone, 'staff-pass-1')
            ->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->postLogin($staff->phone, 'brand-new-pass-1')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_admin_can_move_staff_to_another_tenant(): void
    {
        $super = $this->makeSuperAdmin();
        [$source] = $this->makeTenantWithOwner('Source Shop');
        [$target] = $this->makeTenantWithOwner('Target Shop');
        $staff = $this->makeUser($source, 'staff', 'Moving Staff');

        $this->actingAs($super)
            ->put(route('admin.users.update', $staff), $this->updatePayload($staff, [
                'tenant_id' => $target->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame($target->id, $staff->fresh()->tenant_id);
    }

    public function test_demoting_sole_owner_is_blocked(): void
    {
        $super = $this->makeSuperAdmin();
        [, $owner] = $this->makeTenantWithOwner();

        $this->actingAs($super)
            ->put(route('admin.users.update', $owner), $this->updatePayload($owner, [
                'role' => 'staff',
                'permissions' => Permissions::forRole('staff'),
            ]))
            ->assertSessionHasErrors('role');

        $this->assertSame('owner', $owner->fresh()->role);
    }

    public function test_deactivating_sole_owner_via_edit_is_blocked(): void
    {
        $super = $this->makeSuperAdmin();
        [, $owner] = $this->makeTenantWithOwner();

        $this->actingAs($super)
            ->put(route('admin.users.update', $owner), $this->updatePayload($owner, [
                'is_active' => '0',
            ]))
            ->assertSessionHasErrors('is_active');

        $fresh = $owner->fresh();
        $this->assertSame('owner', $fresh->role);
        $this->assertTrue((bool) $fresh->is_active);
    }

    public function test_super_admin_cannot_change_own_role(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();

        $this->actingAs($super)
            ->put(route('admin.users.update', $super), $this->updatePayload($super, [
                'role' => 'staff',
                'tenant_id' => $tenant->id,
                'permissions' => Permissions::forRole('staff'),
            ]))
            ->assertSessionHasErrors('role');

        $this->assertSame('super_admin', $super->fresh()->role);
    }

    public function test_last_active_super_admin_cannot_be_demoted_or_deactivated(): void
    {
        $actor = $this->makeSuperAdmin('Acting Super');
        $other = $this->makeSuperAdmin('Other Super');
        [$tenant] = $this->makeTenantWithOwner();

        // Demoting the other super is fine while the actor remains.
        $this->actingAs($actor)
            ->put(route('admin.users.update', $other), $this->updatePayload($other, [
                'role' => 'staff',
                'tenant_id' => $tenant->id,
                'permissions' => Permissions::forRole('staff'),
            ]))
            ->assertSessionHasNoErrors();
        $this->assertSame('staff', $other->fresh()->role);
        $this->assertSame(1, User::where('role', 'super_admin')->where('is_active', true)->count());

        // The actor is now the last active super admin: demote/deactivate blocked.
        // (Self-guards fire first here, as any actor is itself a super admin.)
        $this->put(route('admin.users.update', $actor), $this->updatePayload($actor, [
            'role' => 'staff',
            'tenant_id' => $tenant->id,
            'permissions' => Permissions::forRole('staff'),
        ]))->assertSessionHasErrors('role');
        $this->assertSame('super_admin', $actor->fresh()->role);

        $this->put(route('admin.users.update', $actor), $this->updatePayload($actor, [
            'is_active' => '0',
        ]))->assertSessionHasErrors('is_active');
        $this->assertTrue((bool) $actor->fresh()->is_active);
    }

    // --------------------------------------------------------------- toggle-active

    public function test_toggle_active_deactivates_and_reactivates_staff(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Toggle Staff', null, 'staff-pass-1');

        $this->actingAs($super)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.toggle-active', $staff))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');
        $this->assertFalse((bool) $staff->fresh()->is_active);

        // actingAs bypasses the login check, but SetTenant must still 403.
        $this->actingAs($staff->fresh())
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->postLogin($staff->phone, 'staff-pass-1')
            ->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->actingAs($super)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.toggle-active', $staff))
            ->assertSessionHas('status');
        $this->assertTrue((bool) $staff->fresh()->is_active);

        $this->logoutSuperAdmin();
        $this->postLogin($staff->phone, 'staff-pass-1')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_super_admin_cannot_toggle_self_inactive(): void
    {
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->from(route('admin.users.show', $super))
            ->post(route('admin.users.toggle-active', $super))
            ->assertSessionHas('error');

        $this->assertTrue((bool) $super->fresh()->is_active);
    }

    public function test_sole_owner_toggle_active_is_blocked(): void
    {
        $super = $this->makeSuperAdmin();
        [, $owner] = $this->makeTenantWithOwner();

        $this->actingAs($super)
            ->from(route('admin.users.show', $owner))
            ->post(route('admin.users.toggle-active', $owner))
            ->assertSessionHas('error');

        $this->assertTrue((bool) $owner->fresh()->is_active);
    }

    // --------------------------------------------------------------- destroy

    public function test_admin_can_delete_staff(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Deletable Staff');

        $this->actingAs($super)
            ->delete(route('admin.users.destroy', $staff))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }

    public function test_super_admin_cannot_delete_self(): void
    {
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->from(route('admin.users.show', $super))
            ->delete(route('admin.users.destroy', $super))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $super->id]);
    }

    public function test_last_super_admin_cannot_be_deleted(): void
    {
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->from(route('admin.users.show', $super))
            ->delete(route('admin.users.destroy', $super))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $super->id, 'role' => 'super_admin']);
        $this->assertSame(1, User::where('role', 'super_admin')->where('is_active', true)->count());
    }

    public function test_tenant_owner_cannot_be_deleted(): void
    {
        $super = $this->makeSuperAdmin();
        [, $owner] = $this->makeTenantWithOwner();

        $this->actingAs($super)
            ->from(route('admin.users.show', $owner))
            ->delete(route('admin.users.destroy', $owner))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'owner']);
    }

    public function test_other_super_admin_can_be_deleted_when_two_exist(): void
    {
        $actor = $this->makeSuperAdmin('Acting Super');
        $other = $this->makeSuperAdmin('Deletable Super');

        $this->actingAs($actor)
            ->delete(route('admin.users.destroy', $other))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $other->id]);
        $this->assertDatabaseHas('users', ['id' => $actor->id]);
    }

    // --------------------------------------------------------------- reset password

    public function test_admin_reset_password_changes_login_password(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Reset Staff', null, 'staff-pass-1');

        $this->actingAs($super)
            ->from(route('admin.users.show', $staff))
            ->post(route('admin.users.password', $staff), [
                'password' => 'reset-pass-123',
                'password_confirmation' => 'reset-pass-123',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('reset-pass-123', $staff->fresh()->password));

        $this->logoutSuperAdmin();

        $this->postLogin($staff->phone, 'staff-pass-1')
            ->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->postLogin($staff->phone, 'reset-pass-123')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_admin_reset_password_rejects_short_password(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner();
        $staff = $this->makeUser($tenant, 'staff', 'Short Password Staff', null, 'staff-pass-1');

        $this->actingAs($super)
            ->post(route('admin.users.password', $staff), [
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('staff-pass-1', $staff->fresh()->password));
    }

    // --------------------------------------------------------------- permission enforcement (tenant side)

    public function test_viewer_can_view_parties_but_cannot_create(): void
    {
        [$tenant] = $this->makeTenantWithOwner();
        $viewer = $this->makeUser($tenant, 'viewer', 'Party Viewer');

        $this->actingAs($viewer)
            ->get(route('parties.index'))
            ->assertOk();

        $this->actingAs($viewer)
            ->post(route('parties.store'), ['name' => 'Viewer Created Party'])
            ->assertForbidden();

        $this->assertDatabaseMissing('parties', ['name' => 'Viewer Created Party']);
    }

    public function test_viewer_can_view_invoice_but_cannot_void(): void
    {
        [$tenant] = $this->makeTenantWithOwner();
        $viewer = $this->makeUser($tenant, 'viewer', 'Invoice Viewer');
        [, $invoice] = $this->createPartyAndInvoice($tenant);

        app(TenantContext::class)->set($tenant);

        $this->actingAs($viewer)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->number);

        $this->actingAs($viewer)
            ->post(route('invoices.void', $invoice))
            ->assertForbidden();

        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->fresh()->status);
    }

    public function test_staff_default_cannot_open_settings_but_custom_permission_can(): void
    {
        [$tenant] = $this->makeTenantWithOwner();
        $defaultStaff = $this->makeUser($tenant, 'staff', 'Default Staff');
        $customStaff = $this->makeUser($tenant, 'staff', 'Settings Staff', null, 'secret-pass-1', [
            'permissions' => array_values(array_unique(array_merge(Permissions::forRole('staff'), ['settings.manage']))),
        ]);

        $this->actingAs($defaultStaff)
            ->get(route('settings.edit'))
            ->assertForbidden();

        $this->actingAs($customStaff)
            ->get(route('settings.edit'))
            ->assertOk();
    }

    public function test_staff_with_staff_manage_can_open_staff_page(): void
    {
        [$tenant] = $this->makeTenantWithOwner();
        $manager = $this->makeUser($tenant, 'staff', 'Staff Manager Staff', null, 'secret-pass-1', [
            'permissions' => array_values(array_unique(array_merge(Permissions::forRole('staff'), ['staff.manage']))),
        ]);

        $this->actingAs($manager)
            ->get(route('staff.index'))
            ->assertOk();
    }

    public function test_owner_can_open_settings(): void
    {
        [, $owner] = $this->makeTenantWithOwner();

        $this->actingAs($owner)
            ->get(route('settings.edit'))
            ->assertOk();
    }

    // --------------------------------------------------------------- tenants

    public function test_admin_tenants_index_search_and_filters(): void
    {
        $super = $this->makeSuperAdmin();
        $this->makeTenantWithOwner('Zephyr Traders', 'retail', 'Zephyr Owner');
        $this->makeTenantWithOwner('Marigold Supplies', 'pharmacy', 'Marigold Owner');
        $this->makeTenantWithOwner('Dormant Retail', 'retail', 'Dormant Owner', null, 'secret-pass-1', ['is_active' => false]);

        $this->actingAs($super)
            ->get(route('admin.tenants.index', ['q' => 'Zephyr']))
            ->assertOk()
            ->assertSee('Zephyr Traders')
            ->assertSee('Zephyr Owner')
            ->assertDontSee('Marigold Supplies');

        $this->get(route('admin.tenants.index', ['business_type' => 'pharmacy']))
            ->assertOk()
            ->assertSee('Marigold Supplies')
            ->assertDontSee('Zephyr Traders');

        $this->get(route('admin.tenants.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Dormant Retail')
            ->assertDontSee('Zephyr Traders')
            ->assertDontSee('Marigold Supplies');
    }

    public function test_admin_can_create_tenant_with_owner_and_trial(): void
    {
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->post(route('admin.tenants.store'), [
                'business_name' => 'New Kirana Store',
                'business_type' => 'retail',
                'phone' => '+91 98220 55555',
                'gstin' => '',
                'address' => 'Main Road, Pune',
                'plan' => 'trial',
                'owner_name' => 'Kirana Owner',
                'owner_phone' => '+91 98220 55556',
                'owner_password' => 'owner-pass-123',
                'owner_password_confirmation' => 'owner-pass-123',
            ])
            ->assertSessionHasNoErrors();

        $tenant = Tenant::where('name', 'New Kirana Store')->firstOrFail();
        $this->assertNotEmpty($tenant->slug);
        $this->assertSame('trial', $tenant->plan);
        $this->assertNotNull($tenant->trial_ends_at);
        $this->assertTrue($tenant->trial_ends_at->between(now()->addDays(29), now()->addDays(31)));

        $owner = $this->userByPhone('919822055556');
        $this->assertSame('owner', $owner->role);
        $this->assertSame($tenant->id, $owner->tenant_id);
        $this->assertTrue((bool) $owner->is_active);

        $this->logoutSuperAdmin();

        $this->postLogin($owner->phone, 'owner-pass-123')
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_tenant_create_with_duplicate_owner_phone_creates_no_tenant(): void
    {
        $super = $this->makeSuperAdmin();
        [, $existingOwner] = $this->makeTenantWithOwner('Existing Shop', 'retail', 'Existing Owner', '919822066666');
        $before = Tenant::count();

        $this->actingAs($super)
            ->post(route('admin.tenants.store'), [
                'business_name' => 'Should Not Exist Traders',
                'business_type' => 'retail',
                'plan' => 'trial',
                'owner_name' => 'Duplicate Owner Person',
                'owner_phone' => '09822066666',
                'owner_password' => 'owner-pass-123',
                'owner_password_confirmation' => 'owner-pass-123',
            ])
            ->assertSessionHasErrors('owner_phone');

        $this->assertSame($before, Tenant::count());
        $this->assertDatabaseMissing('tenants', ['name' => 'Should Not Exist Traders']);
    }

    public function test_tenant_show_page_sees_owner_and_counts(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant, $owner] = $this->makeTenantWithOwner('Showcase Traders', 'retail', 'Showcase Owner');

        app(TenantContext::class)->run($tenant, function () {
            $first = Party::create(['name' => 'Showcase Party One']);
            Party::create(['name' => 'Showcase Party Two']);
            Invoice::create([
                'party_id' => $first->id,
                'number' => 'INV/SHOW/0001',
                'issue_date' => today()->toDateString(),
                'subtotal_paise' => 10000,
                'tax_paise' => 0,
                'total_paise' => 10000,
                'paid_paise' => 0,
                'status' => Invoice::STATUS_UNPAID,
            ]);
            Payment::create([
                'party_id' => $first->id,
                'amount_paise' => 5000,
                'method' => 'cash',
                'paid_on' => today()->toDateString(),
            ]);
            Payment::create([
                'party_id' => $first->id,
                'amount_paise' => 2500,
                'method' => 'upi',
                'paid_on' => today()->toDateString(),
            ]);
        });

        $this->actingAs($super)
            ->get(route('admin.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Showcase Traders')
            ->assertSee('Showcase Owner')
            ->assertSee(__('admin.parties_count'))
            ->assertSee(__('admin.invoices_count'))
            ->assertSee(__('admin.payments_count'))
            ->assertViewHas('counts.parties', 2)
            ->assertViewHas('counts.invoices', 1)
            ->assertViewHas('counts.payments', 2)
            ->assertViewHas('owner.id', $owner->id);
    }

    public function test_admin_can_edit_tenant_business_type_plan_trial_and_active(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant] = $this->makeTenantWithOwner('Editable Traders', 'retail');

        $this->actingAs($super)
            ->put(route('admin.tenants.update', $tenant), [
                'name' => 'Edited Traders',
                'business_type' => 'pharmacy',
                'phone' => '+91 98220 77777',
                'gstin' => '',
                'address' => 'Edited address',
                'invoice_prefix' => 'inv',
                'plan' => 'pro',
                'trial_ends_at' => '2027-02-03',
                // is_active intentionally omitted: unchecked checkbox means false.
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.tenants.show', $tenant));

        $fresh = $tenant->fresh();
        $this->assertSame('Edited Traders', $fresh->name);
        $this->assertSame('pharmacy', $fresh->business_type);
        $this->assertSame('pro', $fresh->plan);
        $this->assertSame('2027-02-03', $fresh->trial_ends_at->toDateString());
        $this->assertFalse((bool) $fresh->is_active);
        $this->assertSame('INV', $fresh->invoice_prefix);
        $this->assertSame('919822077777', $fresh->phone);
    }

    public function test_tenant_toggle_active_blocks_and_restores_owner_dashboard(): void
    {
        $super = $this->makeSuperAdmin();
        [$tenant, $owner] = $this->makeTenantWithOwner('Toggle Traders');

        $this->actingAs($super)
            ->from(route('admin.tenants.show', $tenant))
            ->post(route('admin.tenants.toggle-active', $tenant))
            ->assertSessionHas('status');
        $this->assertFalse((bool) $tenant->fresh()->is_active);

        $this->actingAs($owner->fresh())
            ->get(route('dashboard'))
            ->assertForbidden();

        $this->actingAs($super)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->post(route('admin.tenants.toggle-active', $tenant))
            ->assertSessionHas('status');
        $this->assertTrue((bool) $tenant->fresh()->is_active);

        // Fresh instance: the earlier request cached the inactive tenant relation.
        $this->actingAs($owner->fresh())
            ->get(route('dashboard'))
            ->assertOk();
    }

    // --------------------------------------------------------------- command

    public function test_create_super_admin_command_creates_and_updates_super_admin(): void
    {
        $exit = Artisan::call('admin:create-super-admin', [
            'phone' => '98111 22222',
            '--password' => 'command-pass-1',
            '--name' => 'Command Super',
        ]);
        $this->assertSame(0, $exit);

        $user = $this->userByPhone('919811122222');
        $this->assertSame('Command Super', $user->name);
        $this->assertSame('super_admin', $user->role);
        $this->assertNull($user->tenant_id);
        $this->assertTrue((bool) $user->is_active);

        $exit = Artisan::call('admin:create-super-admin', [
            'phone' => '+91 9811122222',
            '--password' => 'command-pass-2',
            '--name' => 'Renamed Command Super',
        ]);
        $this->assertSame(0, $exit);

        $this->assertSame(1, User::where('phone', '919811122222')->count());
        $this->assertSame('Renamed Command Super', $this->userByPhone('919811122222')->name);
    }

    public function test_create_super_admin_command_rejects_invalid_phone(): void
    {
        $exit = Artisan::call('admin:create-super-admin', [
            'phone' => '12345',
            '--password' => 'command-pass-1',
            '--name' => 'Bad Phone Super',
        ]);

        $this->assertSame(1, $exit);
        $this->assertDatabaseMissing('users', ['name' => 'Bad Phone Super']);
    }

    // --------------------------------------------------------------- landing

    public function test_guest_landing_and_home_show_key_marketing_strings(): void
    {
        $this->withSession(['locale' => 'en']);

        $strings = [
            'Corrections without breaking the khata',
            'PDF bills',
            'Staff, roles',
            'FEFO',
            'Token queue that restarts daily',
            'promise-to-pay',
            'CSV or Excel-tab import',
            'GSTIN validated for format and checksum',
            'Driving schools',
        ];

        foreach (['/landing', '/'] as $url) {
            $response = $this->get($url)->assertOk();
            foreach ($strings as $string) {
                $response->assertSee($string);
            }
        }
    }

    public function test_super_admin_landing_links_to_admin_panel_not_tenant_dashboard(): void
    {
        $this->withSession(['locale' => 'en']);

        $super = $this->makeSuperAdmin();

        $this->actingAs($super)
            ->get(route('landing.public'))
            ->assertOk()
            ->assertSee('Admin panel')
            ->assertSee(route('admin.dashboard'), false)
            ->assertDontSee(route('dashboard'), false);

        // The '/' behaviour is unchanged: super admins are sent to the panel.
        $this->get(route('home'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_tenant_landing_links_to_tenant_dashboard(): void
    {
        [, $owner] = $this->makeTenantWithOwner();

        $this->actingAs($owner)
            ->get(route('landing.public'))
            ->assertOk()
            ->assertSee(route('dashboard'), false)
            ->assertDontSee('Admin panel');
    }
}
