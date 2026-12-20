<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.enabled' => true]);
    }

    private function makeTenant(string $name = 'Audit Shop', array $overrides = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => $name.' '.$this->seq,
            'slug' => 'audit-shop-'.(++$this->seq).'-'.Str::lower(Str::random(4)),
            'business_type' => 'retail',
        ], $overrides));
    }

    private function makeUser(?Tenant $tenant, string $role = 'owner', array $overrides = []): User
    {
        return User::create(array_merge([
            'tenant_id' => $tenant?->id,
            'name' => ucfirst($role).' '.$this->seq,
            'phone' => (string) (919870000000 + (++$this->seq) * 11),
            'email' => $role.$this->seq.'@example.com',
            'role' => $role,
            'password' => 'secret-pass-1',
            'is_active' => true,
        ], $overrides));
    }

    private function setContext(?Tenant $tenant): void
    {
        $context = app(TenantContext::class);
        if ($tenant === null) {
            $context->forget();
        } else {
            $context->set($tenant);
        }
    }

    public function test_model_crud_writes_audit_entries_with_actor_tenant_and_diffs(): void
    {
        $tenant = $this->makeTenant('Crud Shop');
        $owner = $this->makeUser($tenant, 'owner', ['name' => 'Asha Owner']);
        $this->actingAs($owner);
        $this->setContext($tenant);

        $party = Party::create(['name' => 'Asha', 'phone' => '9822012345']);
        $created = AuditLog::where('event', 'created')
            ->where('auditable_type', Party::class)
            ->where('auditable_id', $party->id)
            ->firstOrFail();

        $this->assertSame($tenant->id, (int) $created->tenant_id);
        $this->assertSame($owner->id, (int) $created->user_id);
        $this->assertSame('Asha Owner', $created->actor_name);
        $this->assertSame('owner', $created->actor_role);
        $this->assertSame('Asha', $created->auditable_label);
        $this->assertSame('Asha', $created->new_values['name']);
        $this->assertNull($created->old_values);

        $oldPhone = $party->phone;
        $party->update(['name' => 'Asha Devi', 'phone' => '9822099999']);

        $updated = AuditLog::where('event', 'updated')
            ->where('auditable_type', Party::class)
            ->where('auditable_id', $party->id)
            ->firstOrFail();
        $this->assertSame('Asha', $updated->old_values['name']);
        $this->assertSame('Asha Devi', $updated->new_values['name']);
        $this->assertSame($oldPhone, $updated->old_values['phone']);
        $this->assertSame('919822099999', $updated->new_values['phone']);
        $this->assertSame('Asha Devi', $updated->auditable_label);

        $party->delete();

        $deleted = AuditLog::where('event', 'deleted')
            ->where('auditable_type', Party::class)
            ->where('auditable_id', $party->id)
            ->firstOrFail();
        $this->assertSame('Asha Devi', $deleted->old_values['name']);
        $this->assertNull($deleted->new_values);
    }

    public function test_sensitive_values_are_redacted_and_non_auditable_noise_is_ignored(): void
    {
        $tenant = $this->makeTenant('Secret Shop');
        $owner = $this->makeUser($tenant, 'owner', ['email' => 'secret@example.com']);
        $this->actingAs($owner);
        $this->setContext($tenant);

        $tenant->update([
            'whatsapp_phone_number_id' => '12345',
            'whatsapp_token' => 'very-secret-whatsapp-token',
        ]);

        $row = AuditLog::where('event', 'updated')
            ->where('auditable_type', Tenant::class)
            ->where('auditable_id', $tenant->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(AuditLogger::REDACTED, $row->new_values['whatsapp_token']);
        $encoded = (string) json_encode([$row->old_values, $row->new_values]);
        $this->assertStringNotContainsString('very-secret-whatsapp-token', $encoded);
        $raw = (string) DB::table('audit_logs')->where('id', $row->id)->value('new_values');
        $this->assertStringNotContainsString('very-secret-whatsapp-token', $raw);

        // Password values and hashes must never reach the audit table.
        $user = $this->makeUser($tenant, 'staff', ['password' => 'ultra-secret-pass-7']);
        $userCreated = AuditLog::where('event', 'created')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->firstOrFail();
        $this->assertSame(AuditLogger::REDACTED, $userCreated->new_values['password']);
        $userEncoded = (string) json_encode([$userCreated->old_values, $userCreated->new_values]);
        $this->assertStringNotContainsString('ultra-secret-pass-7', $userEncoded);
        $this->assertStringNotContainsString('$2y$', $userEncoded);

        // last_login_at and remember_token updates are ignored.
        $before = AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->count();
        $user->forceFill([
            'last_login_at' => now(),
            'remember_token' => 'remember-me-secret',
        ])->save();
        $this->assertSame($before, AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->count());

        // Explicitly recorded values are redacted recursively.
        app(AuditLogger::class)->record('updated', $user, [
            'old' => ['api_key' => 'old-api-key-value', 'nested' => ['authorization' => 'Bearer top-secret']],
            'new' => ['password' => 'new-secret-password', 'pin' => '4321', 'label' => 'ok'],
        ]);
        $custom = AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(AuditLogger::REDACTED, $custom->old_values['api_key']);
        $this->assertSame(AuditLogger::REDACTED, $custom->old_values['nested']['authorization']);
        $this->assertSame(AuditLogger::REDACTED, $custom->new_values['password']);
        $this->assertSame(AuditLogger::REDACTED, $custom->new_values['pin']);
        $this->assertSame('ok', $custom->new_values['label']);
        $customEncoded = (string) json_encode([$custom->old_values, $custom->new_values]);
        foreach (['old-api-key-value', 'Bearer top-secret', 'new-secret-password', '4321'] as $secret) {
            $this->assertStringNotContainsString($secret, $customEncoded);
        }
    }

    public function test_explicit_password_events_replace_generic_updated_rows(): void
    {
        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant, 'owner', ['phone' => '919870005555']);
        $staff = $this->makeUser($tenant, 'staff', ['password' => 'staff-old-pass']);

        $this->actingAs($owner)->post(route('account.password'), [
            'current_password' => 'secret-pass-1',
            'password' => 'owner-new-pass-2',
            'password_confirmation' => 'owner-new-pass-2',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, AuditLog::where('event', 'password_changed')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $owner->id)
            ->count());
        $this->assertSame(0, AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $owner->id)
            ->count());

        $this->actingAs($owner)->post(route('staff.password', $staff->id), [
            'password' => 'staff-new-pass-2',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, AuditLog::where('event', 'admin_password_reset')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $staff->id)
            ->count());
        $this->assertSame(0, AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $staff->id)
            ->count());
        $this->assertTrue(Hash::check('staff-new-pass-2', $staff->fresh()->password));
        $this->assertNotNull($staff->fresh()->remember_token);
    }

    public function test_login_logout_register_and_admin_password_reset_are_audited(): void
    {
        $this->post('/register', [
            'business_name' => 'New Register Shop',
            'business_type' => 'retail',
            'name' => 'New Owner',
            'phone' => '98765 43210',
            'email' => 'NEW.OWNER@Example.com',
            'password' => 'register-pass-1',
            'password_confirmation' => 'register-pass-1',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('phone', '919876543210')->firstOrFail();
        $tenantId = $user->tenant_id;
        $this->assertSame('new.owner@example.com', $user->email);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'created',
            'auditable_type' => Tenant::class,
            'auditable_id' => $tenantId,
            'tenant_id' => $tenantId,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'created',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'tenant_id' => $tenantId,
            'actor_name' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'login',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'user_id' => $user->id,
            'actor_name' => 'New Owner',
            'tenant_id' => $tenantId,
        ]);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'logout',
            'auditable_id' => $user->id,
            'user_id' => $user->id,
        ]);

        $this->post('/login', ['phone' => '9876543210', 'password' => 'register-pass-1'])
            ->assertRedirect(route('dashboard'));
        $this->assertSame(2, AuditLog::where('event', 'login')->where('auditable_id', $user->id)->count());
        $this->assertSame(0, AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->count());

        $super = $this->makeUser(null, 'super_admin', ['password' => 'super-pass-1']);
        $this->actingAs($super)->post(route('admin.users.password', $user), [
            'password' => 'admin-set-pass-2',
            'password_confirmation' => 'admin-set-pass-2',
        ])->assertSessionHasNoErrors();

        $adminReset = AuditLog::where('event', 'admin_password_reset')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('user_id', $super->id)
            ->firstOrFail();
        $this->assertSame($tenantId, (int) $adminReset->tenant_id);
        $this->assertSame('super_admin', $adminReset->actor_role);
        $this->assertSame(0, AuditLog::where('event', 'updated')
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->count());
        $this->assertTrue(Hash::check('admin-set-pass-2', $user->fresh()->password));
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_tenant_audit_page_scopes_data_filters_and_escapes_output(): void
    {
        $tenantA = $this->makeTenant('Alpha Audit');
        $tenantB = $this->makeTenant('Beta Audit');
        $ownerA = $this->makeUser($tenantA, 'owner', ['name' => 'Alpha Owner']);
        $ownerB = $this->makeUser($tenantB, 'owner');
        $staffA = $this->makeUser($tenantA, 'staff');
        $customA = $this->makeUser($tenantA, 'staff', ['permissions' => ['parties.view', 'settings.manage']]);
        $viewerA = $this->makeUser($tenantA, 'viewer');

        $this->actingAs($ownerA);
        $this->setContext($tenantA);
        $partyA = Party::create(['name' => 'Alpha Customer Unique', 'phone' => '9822011111']);
        $partyA->update(['name' => 'Alpha Customer Updated']);
        $xssParty = Party::create(['name' => '<script>alert("audit")</script>', 'phone' => '9822022222']);

        $this->actingAs($ownerB);
        $this->setContext($tenantB);
        $partyB = Party::create(['name' => 'Beta Customer Secret', 'phone' => '9822033333']);
        $this->setContext(null);

        $tenantLogIds = AuditLog::where('tenant_id', $tenantA->id)->orderByDesc('id')->pluck('id')->all();
        $this->assertLessThan(30, count($tenantLogIds));
        $tenantBLogId = AuditLog::where('tenant_id', $tenantB->id)->where('auditable_id', $partyB->id)->value('id');

        $response = $this->actingAs($ownerA)->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Alpha Customer Updated')
            ->assertDontSee('Beta Customer Secret')
            ->assertDontSee('<script>alert("audit")</script>', false)
            ->assertSee('&lt;script&gt;', false);
        $this->assertSame($tenantLogIds, $response->viewData('logs')->pluck('id')->all());
        $this->assertNotContains($tenantBLogId, $response->viewData('logs')->pluck('id')->all());

        $updatedOnly = $this->actingAs($ownerA)->get(route('audit.index', ['event' => 'updated']))->assertOk();
        $this->assertSame(
            AuditLog::where('tenant_id', $tenantA->id)->where('event', 'updated')->pluck('id')->all(),
            $updatedOnly->viewData('logs')->pluck('id')->all()
        );

        $partyRows = $this->actingAs($ownerA)->get(route('audit.index', ['type' => Party::class]))->assertOk();
        $this->assertTrue($partyRows->viewData('logs')->every(fn ($log) => $log->auditable_type === Party::class));
        $this->assertTrue($partyRows->viewData('logs')->contains(fn ($log) => $log->auditable_id === $partyA->id));

        $search = $this->actingAs($ownerA)->get(route('audit.index', ['q' => 'Alpha Customer Updated']))->assertOk();
        $this->assertSame(1, $search->viewData('logs')->total());
        $this->assertSame('Alpha Customer Updated', $search->viewData('logs')->first()->auditable_label);

        $oldXssLog = AuditLog::where('auditable_type', Party::class)->where('auditable_id', $xssParty->id)->firstOrFail();
        DB::table('audit_logs')->where('id', $oldXssLog->id)->update(['created_at' => now()->subDays(5)]);

        $recent = $this->actingAs($ownerA)->get(route('audit.index', ['from' => now()->toDateString()]))->assertOk();
        $this->assertNotContains($oldXssLog->id, $recent->viewData('logs')->pluck('id')->all());
        $oldOnly = $this->actingAs($ownerA)->get(route('audit.index', ['to' => now()->subDays(5)->toDateString()]))->assertOk();
        $this->assertSame([$oldXssLog->id], $oldOnly->viewData('logs')->pluck('id')->all());

        // Invalid filters are ignored instead of raising errors.
        $invalid = $this->actingAs($ownerA)->get(route('audit.index', [
            'event' => 'bogus', 'from' => 'not-a-date', 'to' => '2026-99-99',
        ]))->assertOk();
        $this->assertSame(count($tenantLogIds), $invalid->viewData('logs')->total());

        // Access control: owner and custom-permission staff only.
        $this->actingAs($staffA)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($viewerA)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($customA)->get(route('audit.index'))->assertOk();
        $this->actingAs($ownerA)->get(route('admin.audit.index'))->assertForbidden();
        Auth::guard('web')->logout();
        $this->get(route('admin.audit.index'))->assertRedirect(route('login'));
    }

    public function test_admin_audit_page_is_super_admin_only_and_supports_all_filters(): void
    {
        $tenantA = $this->makeTenant('Admin Alpha');
        $tenantB = $this->makeTenant('Admin Beta');
        $ownerA = $this->makeUser($tenantA, 'owner');
        $ownerB = $this->makeUser($tenantB, 'owner');

        $this->actingAs($ownerA);
        $this->setContext($tenantA);
        $partyA = Party::create(['name' => 'Admin Alpha Party', 'phone' => '9822011111']);
        $partyA->update(['name' => 'Admin Alpha Party Two']);
        $oldParty = Party::create(['name' => 'Admin Old Party', 'phone' => '9822022222']);

        $this->actingAs($ownerB);
        $this->setContext($tenantB);
        $partyB = Party::create(['name' => 'Admin Beta Party', 'phone' => '9822033333']);
        $this->setContext(null);

        $oldLog = AuditLog::where('auditable_type', Party::class)->where('auditable_id', $oldParty->id)->firstOrFail();
        DB::table('audit_logs')->where('id', $oldLog->id)->update(['created_at' => now()->subDays(5)]);

        $super = $this->makeUser(null, 'super_admin');
        $partyAAuditId = AuditLog::where('auditable_type', Party::class)->where('auditable_id', $partyA->id)->where('event', 'created')->value('id');
        $partyBAuditId = AuditLog::where('auditable_type', Party::class)->where('auditable_id', $partyB->id)->value('id');

        $all = $this->actingAs($super)->get(route('admin.audit.index'))->assertOk();
        $allIds = $all->viewData('logs')->pluck('id')->all();
        $this->assertContains($partyAAuditId, $allIds);
        $this->assertContains($partyBAuditId, $allIds);
        $this->assertContains($oldLog->id, $allIds);

        $byTenant = $this->actingAs($super)->get(route('admin.audit.index', ['tenant_id' => $tenantB->id]))->assertOk();
        $tenantLogs = $byTenant->viewData('logs');
        $this->assertTrue($tenantLogs->every(fn ($log) => (int) $log->tenant_id === $tenantB->id));
        $this->assertTrue($tenantLogs->contains(fn ($log) => $log->id === $partyBAuditId));
        $this->assertFalse($tenantLogs->contains(fn ($log) => $log->id === $partyAAuditId));

        $byEvent = $this->actingAs($super)->get(route('admin.audit.index', ['event' => 'updated']))->assertOk();
        $this->assertTrue($byEvent->viewData('logs')->every(fn ($log) => $log->event === 'updated'));
        $this->assertGreaterThanOrEqual(1, $byEvent->viewData('logs')->total());

        $byType = $this->actingAs($super)->get(route('admin.audit.index', ['type' => Party::class]))->assertOk();
        $this->assertTrue($byType->viewData('logs')->every(fn ($log) => $log->auditable_type === Party::class));
        $this->assertFalse($byType->viewData('logs')->contains(fn ($log) => $log->auditable_type === User::class));

        $bySearch = $this->actingAs($super)->get(route('admin.audit.index', ['q' => 'Admin Beta Party']))->assertOk();
        $this->assertTrue($bySearch->viewData('logs')->contains(fn ($log) => $log->id === $partyBAuditId));
        $this->assertFalse($bySearch->viewData('logs')->contains(fn ($log) => $log->id === $partyAAuditId));

        $byFrom = $this->actingAs($super)->get(route('admin.audit.index', ['from' => now()->toDateString()]))->assertOk();
        $this->assertNotContains($oldLog->id, $byFrom->viewData('logs')->pluck('id')->all());

        $byTo = $this->actingAs($super)->get(route('admin.audit.index', ['to' => now()->subDays(5)->toDateString()]))->assertOk();
        $this->assertSame([$oldLog->id], $byTo->viewData('logs')->pluck('id')->all());

        $invalid = $this->actingAs($super)->get(route('admin.audit.index', [
            'event' => 'nope', 'from' => 'bad-date', 'tenant_id' => 'abc',
        ]))->assertOk();
        $this->assertSame(count($allIds), $invalid->viewData('logs')->total());

        // Tenant owners and staff cannot open the platform audit page.
        $this->actingAs($ownerA)->get(route('admin.audit.index'))->assertForbidden();
        $staff = $this->makeUser($tenantA, 'staff');
        $this->actingAs($staff)->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_audit_can_be_disabled_and_write_failures_never_break_model_writes(): void
    {
        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant, 'owner');
        $this->actingAs($owner);
        $this->setContext($tenant);

        config(['audit.enabled' => false]);
        $before = AuditLog::count();
        $party = Party::create(['name' => 'No Audit', 'phone' => '9822012345']);
        $party->update(['name' => 'Still No Audit']);
        app(AuditLogger::class)->record('login', $owner);
        $this->assertSame($before, AuditLog::count());

        config(['audit.enabled' => true]);
        $party->update(['name' => 'Audited Again']);
        $this->assertSame($before + 1, AuditLog::count());

        // Simulate audit storage failure: model writes must still succeed.
        Event::listen('eloquent.creating: '.AuditLog::class, function (): void {
            throw new RuntimeException('audit storage unavailable');
        });

        $survivor = Party::create(['name' => 'Survives Failure', 'phone' => '9822099999']);
        $this->assertNotNull($survivor->id);
        $this->assertDatabaseHas('parties', ['id' => $survivor->id, 'name' => 'Survives Failure']);
        $this->assertSame($before + 1, AuditLog::count());

        app(AuditLogger::class)->record('login', $owner);

        // A controller path (password change) also completes when auditing fails.
        $this->actingAs($owner)->post(route('account.password'), [
            'current_password' => 'secret-pass-1',
            'password' => 'changed-during-outage',
            'password_confirmation' => 'changed-during-outage',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('changed-during-outage', $owner->fresh()->password));
    }

    public function test_audit_event_label_translations_and_fallback(): void
    {
        app()->setLocale('en');
        $this->assertSame(__('messages.audit_event_created'), (new AuditLog(['event' => 'created']))->eventLabel());
        $this->assertSame('some_custom_event', (new AuditLog(['event' => 'some_custom_event']))->eventLabel());

        foreach (['en', 'hi', 'mr'] as $locale) {
            foreach (AuditLog::EVENTS as $event) {
                $key = 'messages.audit_event_'.$event;
                $this->assertNotSame($key, __($key, [], $locale), "Missing {$locale} translation for {$key}");
            }
        }
    }
}
