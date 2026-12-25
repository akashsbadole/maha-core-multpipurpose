<?php

namespace Tests\Feature;

use App\Builder\Models\DailyReport;
use App\Builder\Models\Expense;
use App\Builder\Models\Project;
use App\Catalogue\Models\Enquiry;
use App\Catalogue\Models\Entry;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\Pdf\PdfRenderer;
use App\Services\SupportService;
use App\Support\Phone;
use App\Tenancy\TenantContext;
use App\Transport\Services\LrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function makeTenant(string $type = 'retail', array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'Biz '.($this->seq + 1),
            'slug' => 'biz-'.(++$this->seq).'-'.Str::lower(Str::random(4)),
            'business_type' => $type,
        ], $overrides));
    }

    private function makeUser(?Tenant $tenant, string $role = 'owner', array $overrides = []): User
    {
        return User::create(array_merge([
            'tenant_id' => $tenant?->id,
            'name' => ucfirst($role).' User '.$this->seq,
            'phone' => (string) (919810000000 + (++$this->seq) * 17),
            'role' => $role,
            'password' => 'secret-pass-1',
            'is_active' => true,
        ], $overrides));
    }

    private function makeParty(string $name = 'Customer', string $phone = '9822012345'): Party
    {
        return Party::create(['name' => $name, 'phone' => $phone]);
    }

    private function makeInvoice(Party $party): Invoice
    {
        return app(InvoiceService::class)->create($party, [
            'issue_date' => today()->toDateString(),
            'lines' => [['description' => 'Item', 'qty' => '1', 'rate' => '100', 'gst_rate' => '0']],
        ]);
    }

    // ---------------------------------------------------------------------
    // Public catalogue (regression for ambient TenantContext bug)
    // ---------------------------------------------------------------------

    public function test_public_catalogue_enquiries_work_without_ambient_tenant_context(): void
    {
        $tenant = $this->makeTenant('retail', ['catalog_published' => true]);
        $entry = app(TenantContext::class)->run($tenant, fn () => Entry::create([
            'profile_name' => 'Cotton Kurti',
            'company_name' => 'Shop',
            'is_active' => true,
        ]));

        // Simulate a real public HTTP request: fresh container, no tenant set.
        $this->app->forgetScopedInstances();
        $this->assertNull(app(TenantContext::class)->get());

        $this->post('/catalog/'.$tenant->slug.'/enquiries', [
            'catalogue_entry_id' => $entry->id,
            'name' => 'Public Buyer',
            'phone' => '9822012345',
            'message' => 'Is it available?',
        ])->assertRedirect('/catalog/'.$tenant->slug);

        $this->app->forgetScopedInstances();

        $this->post('/catalog/'.$tenant->slug.'/enquiries', [
            'name' => 'General Buyer',
            'phone' => '9822012346',
            'message' => 'General question',
        ])->assertRedirect('/catalog/'.$tenant->slug);

        $enquiries = Enquiry::withoutGlobalScopes()->orderBy('id')->get();
        $this->assertCount(2, $enquiries);
        $this->assertSame($tenant->id, (int) $enquiries[0]->tenant_id);
        $this->assertSame($entry->id, (int) $enquiries[0]->catalogue_entry_id);
        $this->assertSame($tenant->id, (int) $enquiries[1]->tenant_id);
        $this->assertNull($enquiries[1]->catalogue_entry_id);
    }

    public function test_public_catalogue_rejects_entry_from_another_tenant_and_escapes_output(): void
    {
        $tenantA = $this->makeTenant('retail', ['catalog_published' => true]);
        $tenantB = $this->makeTenant('retail', ['catalog_published' => true]);

        app(TenantContext::class)->run($tenantA, fn () => Entry::create([
            'profile_name' => '<script>alert("xss")</script>',
            'company_name' => 'Shop A',
            'description' => '<img src=x onerror=alert(1)>',
            'is_active' => true,
        ]));
        $entryB = app(TenantContext::class)->run($tenantB, fn () => Entry::create([
            'profile_name' => 'B Entry',
            'company_name' => 'Shop B',
            'is_active' => true,
        ]));

        $this->app->forgetScopedInstances();

        $page = $this->get('/catalog/'.$tenantA->slug)->assertOk();
        $page->assertDontSee('<script>alert("xss")</script>', false);
        $page->assertDontSee('<img src=x onerror=alert(1)>', false);

        $this->post('/catalog/'.$tenantA->slug.'/enquiries', [
            'catalogue_entry_id' => $entryB->id,
            'name' => 'Spoofer',
            'phone' => '9822012345',
            'message' => 'Cross tenant entry',
        ])->assertNotFound();

        $this->assertSame(0, Enquiry::withoutGlobalScopes()->count());
    }

    // ---------------------------------------------------------------------
    // Headers, auth & session
    // ---------------------------------------------------------------------

    public function test_security_headers_are_sent_on_public_and_authenticated_responses(): void
    {
        $login = $this->get('/login')->assertOk();
        $this->assertSecurityHeaders($login);

        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant);
        $dashboard = $this->actingAs($owner)->get('/dashboard')->assertOk();
        $this->assertSecurityHeaders($dashboard);
    }

    private function assertSecurityHeaders($response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
    }

    public function test_guests_are_redirected_to_login_from_all_protected_areas(): void
    {
        $paths = [
            '/dashboard', '/parties', '/parties/create', '/invoices', '/invoices/create', '/reminders',
            '/settings', '/staff', '/summary', '/support', '/catalogue', '/catalogue/enquiries',
            '/admin', '/admin/users', '/admin/tenants',
            '/society/flats', '/pharmacy/sales', '/retail/bills', '/clinic/today', '/coaching/students',
            '/gym/memberships', '/events', '/tailor/orders', '/salon', '/agri', '/dairy', '/transport',
            '/builder', '/photographer/bookings', '/broker', '/driving-school',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_login_logout_and_password_change_flows(): void
    {
        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant, 'owner', ['phone' => '919822012345']);

        $this->assertNotSame('secret-pass-1', $owner->getAuthPassword());
        $this->assertTrue(Hash::check('secret-pass-1', $owner->getAuthPassword()));

        $this->post('/login', ['phone' => '919822012345', 'password' => 'wrong-pass'])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->post('/login', ['phone' => '98220 12345', 'password' => 'secret-pass-1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull($owner->fresh()->last_login_at);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($owner)->post(route('account.password'), [
            'current_password' => 'wrong-pass',
            'password' => 'new-secret-9',
            'password_confirmation' => 'new-secret-9',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($owner)->post(route('account.password'), [
            'current_password' => 'secret-pass-1',
            'password' => 'new-secret-9',
            'password_confirmation' => 'new-secret-9',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-secret-9', $owner->fresh()->getAuthPassword()));
    }

    public function test_inactive_user_is_rejected_on_login_and_mid_session(): void
    {
        $tenant = $this->makeTenant();
        $inactive = $this->makeUser($tenant, 'owner', ['is_active' => false]);

        $this->post('/login', ['phone' => $inactive->phone, 'password' => 'secret-pass-1'])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();

        $active = $this->makeUser($tenant, 'owner');
        $this->actingAs($active)->get('/dashboard')->assertOk();
        $active->update(['is_active' => false]);

        $this->actingAs($active->fresh())->get('/dashboard')->assertForbidden();
        $this->actingAs($active->fresh())->get('/parties')->assertForbidden();
    }

    public function test_inactive_tenant_and_expired_trial_are_blocked(): void
    {
        $inactiveTenant = $this->makeTenant('retail', ['is_active' => false]);
        $inactiveOwner = $this->makeUser($inactiveTenant);
        $this->actingAs($inactiveOwner)->get('/dashboard')->assertForbidden();

        $expired = $this->makeTenant('retail', ['plan' => 'trial', 'trial_ends_at' => now()->subDay()]);
        $expiredOwner = $this->makeUser($expired);
        $this->actingAs($expiredOwner)->get('/dashboard')->assertForbidden();
        $this->actingAs($expiredOwner)->get('/parties')->assertForbidden();
    }

    // ---------------------------------------------------------------------
    // Roles / permissions / platform admin boundary
    // ---------------------------------------------------------------------

    public function test_role_and_platform_permission_boundaries(): void
    {
        $tenantA = $this->makeTenant('retail');
        $owner = $this->makeUser($tenantA, 'owner');
        $staff = $this->makeUser($tenantA, 'staff');
        $viewer = $this->makeUser($tenantA, 'viewer');
        $superAdmin = $this->makeUser(null, 'super_admin');

        // Platform area is super-admin only; tenant areas reject super admin (no tenant).
        foreach ([$owner, $staff, $viewer] as $user) {
            $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        }
        $this->actingAs($superAdmin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('dashboard'))->assertForbidden();

        // Settings / staff / summary: owner only.
        $this->actingAs($owner)->get(route('settings.edit'))->assertOk();
        $this->actingAs($owner)->get(route('staff.index'))->assertOk();
        $this->actingAs($owner)->get(route('summary.index'))->assertOk();
        foreach ([$staff, $viewer] as $user) {
            $this->actingAs($user)->get(route('settings.edit'))->assertForbidden();
            $this->actingAs($user)->get(route('staff.index'))->assertForbidden();
            $this->actingAs($user)->get(route('summary.index'))->assertForbidden();
            $this->actingAs($user)->post(route('staff.store'), [
                'name' => 'Nope', 'phone' => '9822012398', 'password' => 'secret-pass-1',
            ])->assertForbidden();
        }

        // Viewer is read-only for billing, but may raise support tickets and view catalogue.
        $this->actingAs($viewer)->get(route('parties.index'))->assertOk();
        $this->actingAs($viewer)->get(route('invoices.index'))->assertOk();
        $this->actingAs($viewer)->get(route('catalogue.entries.index'))->assertOk();
        $this->actingAs($viewer)->get(route('catalogue.entries.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('parties.store'), [
            'name' => 'Viewer Party', 'phone' => '9822012397',
        ])->assertForbidden();
        $this->actingAs($viewer)->post(route('invoices.store'), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('support.store'), [
            'subject' => 'Need help', 'category' => 'general', 'priority' => 'normal', 'body' => 'Question',
        ])->assertRedirect();
        $this->assertSame(1, SupportTicket::where('tenant_id', $tenantA->id)->count());

        // Staff can do day-to-day billing but cannot change settings or manage staff.
        $this->actingAs($staff)->post(route('parties.store'), [
            'name' => 'Staff Party', 'phone' => '9822012396',
        ])->assertRedirect();
        $this->assertSame(1, Party::withoutGlobalScopes()->where('tenant_id', $tenantA->id)->count());
        $this->actingAs($staff)->put(route('settings.update'), [
            'name' => 'Hacked', 'invoice_prefix' => 'HH',
        ])->assertForbidden();
    }

    // ---------------------------------------------------------------------
    // Viewer read-only UI and route gating
    // ---------------------------------------------------------------------

    public function test_driving_school_viewer_only_sees_lessons_attendance_and_support(): void
    {
        $tenant = $this->makeTenant('driving_school');
        $owner = $this->makeUser($tenant, 'owner');
        $viewer = $this->makeUser($tenant, 'viewer');

        [$party, $invoice, $payment] = app(TenantContext::class)->run($tenant, function () {
            $party = $this->makeParty('Viewer Customer', '9822012391');
            $invoice = $this->makeInvoice($party);
            $payment = app(PaymentService::class)->record($party, 10000, [
                'method' => 'cash',
                'paid_on' => today()->toDateString(),
            ]);

            return [$party, $invoice, $payment];
        });

        // Driving-school viewer portal has only module view + support permissions.
        $this->assertSame(['driving_school.view', 'support.use'], $viewer->effectivePermissions());
        $this->assertFalse($viewer->hasPermission('parties.view'));
        $this->assertFalse($viewer->hasPermission('invoices.view'));
        $this->assertFalse($viewer->hasPermission('payments.view'));

        // Billing, customer, student and admin pages are all blocked for viewer.
        $forbidden = [
            route('parties.index'),
            route('parties.show', $party),
            route('parties.create'),
            route('parties.edit', $party),
            route('invoices.index'),
            route('invoices.show', $invoice),
            route('invoices.create'),
            route('invoices.edit', $invoice),
            route('payments.index', $party),
            route('payments.create', $party),
            route('payments.edit', $payment),
            route('reminders.index'),
            route('driving-school.students.index'),
            route('driving-school.students.create'),
            route('driving-school.courses.index'),
            route('driving-school.courses.create'),
            route('driving-school.instructors.index'),
            route('driving-school.vehicles.index'),
        ];
        foreach ($forbidden as $url) {
            $this->actingAs($viewer)->get($url)->assertForbidden();
        }

        // /dashboard sends driving-school viewers to their module portal.
        $this->actingAs($viewer)->get(route('dashboard'))
            ->assertRedirect(route('driving-school.index'));

        $this->actingAs($viewer)->get(route('driving-school.index'))
            ->assertOk()
            ->assertSee(__('driving_school.upcoming_lessons'))
            ->assertSee(__('driving_school.attendance'))
            ->assertSee(route('support.index'), false)
            ->assertDontSee(route('dashboard'), false)
            ->assertDontSee(route('parties.index'), false)
            ->assertDontSee(route('invoices.index'), false)
            ->assertDontSee(route('invoices.create'), false)
            ->assertDontSee(route('parties.create'), false)
            ->assertDontSee(route('payments.index', $party), false)
            ->assertDontSee(route('reminders.index'), false)
            ->assertDontSee(route('settings.edit'), false)
            ->assertDontSee(route('staff.index'), false)
            ->assertDontSee(route('summary.index'), false)
            ->assertDontSee(route('driving-school.students.index'), false)
            ->assertDontSee(route('driving-school.courses.index'), false);

        $this->actingAs($viewer)->get(route('driving-school.lessons.index'))
            ->assertOk()
            ->assertSee(__('driving_school.attendance'))
            ->assertDontSee(route('driving-school.students.index'), false)
            ->assertDontSee('action="' . route('driving-school.lessons.store') . '"', false)
            ->assertDontSee(route('driving-school.students.create'), false);

        $this->actingAs($viewer)->get(route('support.index'))->assertOk();

        // Owner still sees the admin navigation and action controls.
        $this->actingAs($owner)->get(route('parties.show', $party))
            ->assertOk()
            ->assertSee(route('invoices.create'), false)
            ->assertSee(route('payments.create', $party), false)
            ->assertSee(route('parties.edit', $party), false);
    }

    public function test_retail_viewer_sees_read_only_billing_pages_without_admin_controls(): void
    {
        $tenant = $this->makeTenant('retail');
        $owner = $this->makeUser($tenant, 'owner');
        $viewer = $this->makeUser($tenant, 'viewer');

        [$party, $invoice, $payment] = app(TenantContext::class)->run($tenant, function () {
            $party = $this->makeParty('Retail Customer', '9822012392');
            $invoice = $this->makeInvoice($party);
            $payment = app(PaymentService::class)->record($party, 10000, [
                'method' => 'cash',
                'paid_on' => today()->toDateString(),
            ]);

            return [$party, $invoice, $payment];
        });

        $forbidden = [
            route('parties.create'),
            route('parties.edit', $party),
            route('invoices.create'),
            route('invoices.edit', $invoice),
            route('payments.create', $party),
            route('payments.edit', $payment),
            route('reminders.index'),
        ];
        foreach ($forbidden as $url) {
            $this->actingAs($viewer)->get($url)->assertForbidden();
        }

        // Dashboard and sidebar expose no admin navigation or action buttons.
        $this->actingAs($viewer)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('invoices.create'), false)
            ->assertDontSee(route('parties.create'), false)
            ->assertDontSee(route('reminders.index'), false)
            ->assertDontSee(route('settings.edit'), false)
            ->assertDontSee(route('staff.index'), false)
            ->assertDontSee(route('summary.index'), false);

        $this->actingAs($viewer)->get(route('parties.index'))
            ->assertOk()
            ->assertDontSee(route('parties.create'), false)
            ->assertDontSee(route('parties.import-csv'), false);

        $this->actingAs($viewer)->get(route('parties.show', $party))
            ->assertOk()
            ->assertDontSee(route('invoices.create'), false)
            ->assertDontSee(route('payments.create', $party), false)
            ->assertDontSee(route('parties.edit', $party), false)
            ->assertDontSee('action="' . route('parties.destroy', $party) . '"', false)
            ->assertDontSee(route('parties.statement.pdf', $party), false)
            ->assertDontSee(route('reminders.store', $party), false);

        $this->actingAs($viewer)->get(route('invoices.index'))
            ->assertOk()
            ->assertDontSee(route('invoices.create'), false);

        $this->actingAs($viewer)->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertDontSee(route('invoices.edit', $invoice), false)
            ->assertDontSee(route('invoices.void', $invoice), false)
            ->assertDontSee(route('invoices.pdf', $invoice), false)
            ->assertDontSee(route('invoices.share', $invoice), false)
            ->assertDontSee(route('invoices.attachments.store', $invoice), false)
            ->assertDontSee(route('invoices.credit-notes.store', $invoice), false);

        $this->actingAs($viewer)->get(route('payments.index', $party))
            ->assertOk()
            ->assertDontSee(route('payments.create', $party), false)
            ->assertDontSee(route('payments.edit', $payment), false)
            ->assertDontSee(route('payments.destroy', $payment), false)
            ->assertDontSee(route('payments.receipt.pdf', $payment), false);

        // Owner still sees the admin navigation and action controls.
        $this->actingAs($owner)->get(route('parties.show', $party))
            ->assertOk()
            ->assertSee(route('invoices.create'), false)
            ->assertSee(route('payments.create', $party), false)
            ->assertSee(route('parties.edit', $party), false);
    }

    // ---------------------------------------------------------------------
    // Privilege-field mass assignment
    // ---------------------------------------------------------------------

    public function test_register_ignores_privilege_fields_from_request(): void
    {
        $this->post('/register', [
            'business_name' => 'New Shop',
            'business_type' => 'retail',
            'name' => 'Founder',
            'phone' => '9822012345',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            'role' => 'super_admin',
            'is_active' => '0',
            'tenant_id' => 9999,
            'plan' => 'pro',
            'permissions' => ['platform.users.manage'],
            'catalog_published' => '1',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('phone', Phone::normalize('9822012345'))->firstOrFail();
        $tenant = Tenant::findOrFail($user->tenant_id);

        $this->assertSame('owner', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->permissions);
        $this->assertNotSame(9999, $user->tenant_id);
        $this->assertNotSame('pro', $tenant->plan);
        $this->assertFalse((bool) $tenant->catalog_published);
    }

    public function test_staff_settings_and_catalogue_ignore_privilege_fields(): void
    {
        $tenantA = $this->makeTenant('retail');
        $tenantB = $this->makeTenant('retail');
        $owner = $this->makeUser($tenantA, 'owner');

        // Privileged role escalation is rejected (only staff/accountant/viewer allowed).
        $this->actingAs($owner)->post(route('staff.store'), [
            'name' => 'Bad Role',
            'phone' => '9822012345',
            'password' => 'secret-pass-1',
            'role' => 'owner',
            'is_active' => '0',
            'tenant_id' => $tenantB->id,
        ])->assertSessionHasErrors('role');
        $this->assertNull(User::where('phone', Phone::normalize('9822012345'))->first());

        // Invalid custom permission is rejected.
        $this->actingAs($owner)->post(route('staff.store'), [
            'name' => 'New Staff',
            'phone' => '9822012346',
            'password' => 'secret-pass-1',
            'role' => 'accountant',
            'is_active' => '0',
            'tenant_id' => $tenantB->id,
            'permissions' => ['reports.summary', 'not.a.real.permission'],
        ])->assertSessionHasErrors('permissions.1');

        // Valid staff creation forces own tenant/active and accepts only allowed custom permissions.
        $this->actingAs($owner)->post(route('staff.store'), [
            'name' => 'New Staff',
            'phone' => '9822012346',
            'password' => 'secret-pass-1',
            'role' => 'accountant',
            'is_active' => '0',
            'tenant_id' => $tenantB->id,
            'permissions' => ['reports.summary', 'payments.view'],
        ])->assertRedirect();

        $staff = User::where('phone', Phone::normalize('9822012346'))->firstOrFail();
        $this->assertSame('accountant', $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertSame($tenantA->id, (int) $staff->tenant_id);
        $this->assertSame(['reports.summary', 'payments.view'], $staff->permissions);

        // Tenant settings cannot change plan/active status/catalogue publishing.
        $before = Tenant::findOrFail($tenantA->id);
        $this->actingAs($owner)->put(route('settings.update'), [
            'name' => 'Renamed Shop',
            'invoice_prefix' => 'RS',
            'plan' => 'pro',
            'is_active' => '0',
            'trial_ends_at' => now()->addYear()->toDateString(),
            'catalog_published' => '1',
        ])->assertRedirect(route('settings.edit'));

        $after = Tenant::findOrFail($tenantA->id);
        $this->assertSame('Renamed Shop', $after->name);
        $this->assertSame($before->plan, $after->plan);
        $this->assertTrue($after->is_active);
        $this->assertSame($before->trial_ends_at?->toDateTimeString(), $after->trial_ends_at?->toDateTimeString());
        $this->assertFalse((bool) $after->catalog_published);

        // Catalogue entry creation forces the caller's tenant and ignores photo_path input.
        app(TenantContext::class)->set($tenantA);
        $this->actingAs($owner)->post(route('catalogue.entries.store'), [
            'profile_name' => 'Entry One',
            'is_active' => '1',
            'tenant_id' => $tenantB->id,
            'photo_path' => '../../etc/passwd',
        ])->assertRedirect(route('catalogue.entries.index'));

        $entry = Entry::withoutGlobalScopes()->where('profile_name', 'Entry One')->firstOrFail();
        $this->assertSame($tenantA->id, (int) $entry->tenant_id);
        $this->assertNull($entry->photo_path);
    }

    // ---------------------------------------------------------------------
    // Cross-tenant isolation (core records & private files)
    // ---------------------------------------------------------------------

    public function test_core_crud_endpoints_are_tenant_isolated(): void
    {
        $tenantA = $this->makeTenant('retail');
        $tenantB = $this->makeTenant('retail');
        $ownerA = $this->makeUser($tenantA, 'owner');
        $ownerB = $this->makeUser($tenantB, 'owner');
        $staffA = $this->makeUser($tenantA, 'staff');

        [$partyA, $invoiceA, $paymentA, $ticketA] = app(TenantContext::class)->run($tenantA, function () use ($ownerA) {
            $party = $this->makeParty('Tenant A Customer');
            $invoice = $this->makeInvoice($party);
            $payment = app(PaymentService::class)->record($party, 5000, [
                'method' => 'cash', 'paid_on' => today()->toDateString(),
            ]);
            $ticket = app(SupportService::class)->create($ownerA, [
                'subject' => 'Private ticket', 'category' => 'general', 'priority' => 'normal', 'body' => 'Secret',
            ]);

            return [$party, $invoice, $payment, $ticket];
        });

        $b = $ownerB;
        $staffName = $staffA->name;
        $staffPhone = $staffA->phone;

        $this->actingAs($b)->get(route('parties.show', $partyA))->assertNotFound();
        $this->actingAs($b)->get(route('parties.edit', $partyA))->assertNotFound();
        $this->actingAs($b)->put(route('parties.update', $partyA), ['name' => 'Hacked', 'phone' => '9822012391'])->assertNotFound();
        $this->actingAs($b)->delete(route('parties.destroy', $partyA))->assertNotFound();

        $this->actingAs($b)->get(route('invoices.show', $invoiceA))->assertNotFound();
        $this->actingAs($b)->get(route('invoices.edit', $invoiceA))->assertNotFound();
        $this->actingAs($b)->put(route('invoices.update', $invoiceA), [])->assertNotFound();
        $this->actingAs($b)->post(route('invoices.void', $invoiceA))->assertNotFound();
        $this->actingAs($b)->get(route('invoices.pdf', $invoiceA))->assertNotFound();
        $this->actingAs($b)->post(route('invoices.share', $invoiceA))->assertNotFound();

        $this->actingAs($b)->get(route('payments.index', $partyA))->assertNotFound();
        $this->actingAs($b)->get(route('payments.create', $partyA))->assertNotFound();
        $this->actingAs($b)->post(route('payments.store', $partyA), [
            'amount' => '100', 'method' => 'cash', 'paid_on' => today()->toDateString(),
        ])->assertNotFound();
        $this->actingAs($b)->get(route('payments.edit', $paymentA))->assertNotFound();
        $this->actingAs($b)->put(route('payments.update', $paymentA), [])->assertNotFound();
        $this->actingAs($b)->delete(route('payments.destroy', $paymentA))->assertNotFound();

        $this->actingAs($b)->put(route('staff.update', $staffA->id), [
            'name' => 'Hacked Staff', 'phone' => '9822012392',
        ])->assertNotFound();
        $this->actingAs($b)->post(route('staff.password', $staffA->id), ['password' => 'new-secret-9'])->assertNotFound();
        $this->actingAs($b)->delete(route('staff.destroy', $staffA->id))->assertNotFound();

        $this->actingAs($b)->get(route('support.show', $ticketA->id))->assertNotFound();
        $this->actingAs($b)->post(route('support.replies.store', $ticketA->id), ['body' => 'Hijack'])->assertNotFound();
        $this->actingAs($b)->post(route('support.close', $ticketA->id))->assertNotFound();
        $this->actingAs($b)->post(route('support.reopen', $ticketA->id))->assertNotFound();

        // Nothing was changed by the foreign tenant.
        app(TenantContext::class)->run($tenantA, function () use ($partyA, $invoiceA, $paymentA, $staffA, $ticketA, $staffName, $staffPhone) {
            $this->assertSame('Tenant A Customer', $partyA->fresh()->name);
            $this->assertSame(Invoice::STATUS_PARTIAL, $invoiceA->fresh()->status);
            $this->assertSame(1, Payment::count());
            $this->assertSame(5000, (int) $paymentA->fresh()->amount_paise);
            $staff = $staffA->fresh();
            $this->assertSame($staffName, $staff->name);
            $this->assertSame($staffPhone, $staff->phone);
            $this->assertTrue(Hash::check('secret-pass-1', $staff->getAuthPassword()));
            $this->assertSame('open', $ticketA->fresh()->status);
        });
    }

    public function test_private_pod_file_is_tenant_scoped_and_upload_requires_image(): void
    {
        Storage::fake('local');
        $tenantA = $this->makeTenant('transport');
        $tenantB = $this->makeTenant('transport');
        $ownerA = $this->makeUser($tenantA, 'owner');
        $ownerB = $this->makeUser($tenantB, 'owner');

        $lr = app(TenantContext::class)->run($tenantA, function () {
            $party = $this->makeParty('Consignor');
            $lr = app(LrService::class)->create([
                'lr_date' => today()->toDateString(), 'consignor_party_id' => $party->id,
                'consignee_name' => 'Receiver', 'from_place' => 'Pune', 'to_place' => 'Mumbai',
                'goods_desc' => 'Boxes', 'packages' => 5, 'weight_kg' => 100,
                'freight_rupees' => 1000, 'freight_type' => 'to_be_billed',
            ]);

            return $lr;
        });

        $this->actingAs($ownerA)->post(route('transport.lrs.pod', $lr), [
            'pod_photo' => UploadedFile::fake()->createWithContent('pod.html', '<script>alert(1)</script>'),
        ])->assertSessionHasErrors('pod_photo');
        $this->assertNull($lr->fresh()->pod_photo_path);

        $this->actingAs($ownerA)->post(route('transport.lrs.pod', $lr), [
            'pod_photo' => UploadedFile::fake()->image('pod.jpg'),
        ])->assertRedirect();
        $path = $lr->fresh()->pod_photo_path;
        $this->assertNotEmpty($path);
        $this->assertTrue(Storage::disk('local')->exists($path));

        $this->actingAs($ownerA)->get(route('transport.lrs.pod.download', $lr))->assertOk();
        $this->actingAs($ownerB)->get(route('transport.lrs.pod.download', $lr))->assertNotFound();
    }

    public function test_builder_uploads_reject_non_image_files(): void
    {
        Storage::fake('local');
        $tenant = $this->makeTenant('builder');
        $owner = $this->makeUser($tenant, 'owner');
        $project = app(TenantContext::class)->run($tenant, fn () => Project::create([
            'name' => 'Site A', 'contract_paise' => 100000,
        ]));

        $this->actingAs($owner)->post(route('builder.projects.expenses.store', $project), [
            'head' => 'material',
            'label' => 'Bad bill',
            'amount' => '100',
            'spent_on' => today()->toDateString(),
            'bill_photo' => UploadedFile::fake()->createWithContent('bill.html', '<html>evil</html>'),
        ])->assertSessionHasErrors('bill_photo');
        $this->assertSame(0, Expense::withoutGlobalScopes()->count());

        $this->actingAs($owner)->post(route('builder.projects.reports.store', $project), [
            'on_date' => today()->toDateString(),
            'notes' => 'Bad photo',
            'photos' => [UploadedFile::fake()->createWithContent('site.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>')],
        ])->assertSessionHasErrors('photos.0');
        $this->assertSame(0, DailyReport::withoutGlobalScopes()->count());
    }

    // ---------------------------------------------------------------------
    // Upload validation (logo)
    // ---------------------------------------------------------------------

    public function test_settings_logo_rejects_svg_and_accepts_raster_images(): void
    {
        Storage::fake('public');
        $tenant = $this->makeTenant('retail');
        $owner = $this->makeUser($tenant, 'owner');

        $svg = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script></svg>'
        );

        $this->actingAs($owner)->put(route('settings.update'), [
            'name' => 'Logo Shop',
            'invoice_prefix' => 'LS',
            'logo' => $svg,
        ])->assertSessionHasErrors('logo');
        $this->assertNull(Tenant::findOrFail($tenant->id)->logo);

        $png = UploadedFile::fake()->image('logo.png', 120, 120);
        $this->actingAs($owner)->put(route('settings.update'), [
            'name' => 'Logo Shop',
            'invoice_prefix' => 'LS',
            'logo' => $png,
        ])->assertRedirect(route('settings.edit'));

        $logo = Tenant::findOrFail($tenant->id)->logo;
        $this->assertStringStartsWith('tenant-logos/'.$tenant->id.'/', (string) $logo);
        Storage::disk('public')->assertExists($logo);
    }

    // ---------------------------------------------------------------------
    // Module gating
    // ---------------------------------------------------------------------

    public function test_each_business_type_reaches_only_its_own_module(): void
    {
        $modules = [
            'society' => ['type' => 'society', 'path' => '/society/flats'],
            'pharmacy' => ['type' => 'pharmacy', 'path' => '/pharmacy/sales'],
            'retail' => ['type' => 'retail', 'path' => '/retail/bills'],
            'clinic' => ['type' => 'clinic', 'path' => '/clinic/today'],
            'coaching' => ['type' => 'coaching', 'path' => '/coaching/students'],
            'gym' => ['type' => 'gym', 'path' => '/gym/memberships'],
            'events' => ['type' => 'events', 'path' => '/events'],
            'tailor' => ['type' => 'tailor', 'path' => '/tailor/orders'],
            'salon' => ['type' => 'salon', 'path' => '/salon'],
            'agri' => ['type' => 'agri', 'path' => '/agri'],
            'dairy' => ['type' => 'dairy', 'path' => '/dairy'],
            'transport' => ['type' => 'transport', 'path' => '/transport'],
            'builder' => ['type' => 'builder', 'path' => '/builder'],
            'photographer' => ['type' => 'photographer', 'path' => '/photographer/bookings'],
            'broker' => ['type' => 'broker', 'path' => '/broker'],
            'driving-school' => ['type' => 'driving_school', 'path' => '/driving-school'],
        ];

        foreach ($modules as $module) {
            $tenant = $this->makeTenant($module['type']);
            $owner = $this->makeUser($tenant, 'owner');
            $this->actingAs($owner)->get($module['path'])->assertOk();
        }

        $retailTenant = $this->makeTenant('retail');
        $retailOwner = $this->makeUser($retailTenant, 'owner');
        foreach ($modules as $prefix => $module) {
            if ($prefix === 'retail') {
                continue;
            }
            $this->actingAs($retailOwner)->get($module['path'])->assertNotFound();
        }
    }

    // ---------------------------------------------------------------------
    // Signed links & locale redirects
    // ---------------------------------------------------------------------

    public function test_signed_passbook_link_tampering_and_bad_dates_are_safe(): void
    {
        if (! PdfRenderer::available()) {
            $this->markTestSkipped('mpdf/mpdf is not installed.');
        }

        $tenant = $this->makeTenant('dairy');
        $party = app(TenantContext::class)->run($tenant, fn () => $this->makeParty('Farmer'));

        $unsigned = route('share.doc', ['kind' => 'passbook', 'id' => $party->id]);
        $this->get($unsigned)->assertForbidden();

        $valid = URL::temporarySignedRoute('share.doc', now()->addDay(), [
            'kind' => 'passbook', 'id' => $party->id, 'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ]);
        $this->get(str_replace('/doc/passbook/', '/doc/booking-confirmation/', $valid))->assertForbidden();
        $this->get(str_replace('from='.today()->toDateString(), 'from='.today()->subDay()->toDateString(), $valid))->assertForbidden();

        $badDates = URL::temporarySignedRoute('share.doc', now()->addDay(), [
            'kind' => 'passbook', 'id' => $party->id, 'from' => 'not-a-date', 'to' => 'also-bad',
        ]);
        $this->get($badDates)->assertNotFound();

        $unknownKind = URL::temporarySignedRoute('share.doc', now()->addDay(), ['kind' => 'nope', 'id' => $party->id]);
        $this->get($unknownKind)->assertNotFound();
    }

    public function test_locale_switch_never_redirects_to_an_offsite_referer(): void
    {
        $this->withHeaders(['Referer' => 'https://evil.example/phish'])
            ->get('/lang/hi')
            ->assertRedirect(route('home'))
            ->assertSessionHas('locale', 'hi');

        $this->withHeaders(['Referer' => '//evil.example/phish'])
            ->get('/lang/en')
            ->assertRedirect(route('home'));
    }
}
