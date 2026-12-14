<?php

namespace Tests\Feature;

use App\Models\ErrorIssue;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ErrorTrackerService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ErrorTrackerTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['error_tracker.enabled' => true]);
        $this->tenant = Tenant::create([
            'name' => 'Tracker Shop',
            'slug' => 'tracker-shop-'.Str::lower(Str::random(4)),
            'business_type' => 'retail',
        ]);
        $this->owner = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919850000001',
            'role' => 'owner', 'password' => 'secret-pass-1', 'is_active' => true,
        ]);
        $this->superAdmin = User::create([
            'tenant_id' => null, 'name' => 'Super', 'phone' => '919850000002',
            'role' => 'super_admin', 'password' => 'secret-pass-1', 'is_active' => true,
        ]);
        app(TenantContext::class)->set($this->tenant);
        $this->actingAs($this->owner);
    }

    private function boom(string $message = 'Boom happened'): RuntimeException
    {
        try {
            throw new RuntimeException($message);
        } catch (RuntimeException $e) {
            return $e;
        }
    }

    public function test_same_exception_groups_into_one_issue_with_count(): void
    {
        $svc = app(ErrorTrackerService::class);
        $svc->capture($this->boom('Invoice 111 failed'));
        $svc->capture($this->boom('Invoice 222 failed'));

        $this->assertSame(1, ErrorIssue::count());
        $issue = ErrorIssue::first();
        $this->assertSame(2, (int) $issue->occurrences);
        $this->assertSame('unresolved', $issue->status);
        $this->assertSame($this->tenant->id, (int) $issue->last_tenant_id);
    }

    public function test_expected_exceptions_are_skipped_and_disabled_captures_nothing(): void
    {
        $svc = app(ErrorTrackerService::class);
        $svc->capture(new NotFoundHttpException());
        $svc->capture(ValidationException::withMessages(['x' => 'bad']));
        $this->assertSame(0, ErrorIssue::count());

        config(['error_tracker.enabled' => false]);
        $svc->capture($this->boom());
        $this->assertSame(0, ErrorIssue::count());
    }

    public function test_stored_issue_contains_no_seeded_secrets(): void
    {
        app(ErrorTrackerService::class)->capture($this->boom('Failed for 9822012345 password=hunter2'));

        $issue = ErrorIssue::first();
        $this->assertStringNotContainsString('9822012345', $issue->message);
        $this->assertStringNotContainsString('hunter2', json_encode($issue->context));
        $this->assertStringNotContainsString('9822012345', json_encode($issue->context));
    }

    public function test_resolved_issue_reopens_on_regression_and_prune_removes_old_resolved(): void
    {
        $svc = app(ErrorTrackerService::class);
        $svc->capture($this->boom('Regress me'));
        $issue = ErrorIssue::first();
        $issue->update(['status' => 'resolved']);

        $svc->capture($this->boom('Regress me'));
        $this->assertSame('unresolved', $issue->refresh()->status);

        $issue->update(['status' => 'resolved', 'last_seen_at' => now()->subDays(120)]);
        Artisan::call('errors:prune');
        $this->assertSame(0, ErrorIssue::count());
    }

    public function test_admin_error_pages_and_tenant_blocked(): void
    {
        app(ErrorTrackerService::class)->capture($this->boom('Admin visible boom'));
        $issue = ErrorIssue::first();

        $this->actingAs($this->superAdmin)->get(route('admin.errors.index'))->assertOk()->assertSee('Admin visible boom');
        $this->actingAs($this->superAdmin)->get(route('admin.errors.show', $issue))->assertOk();

        $this->actingAs($this->owner)->get(route('admin.errors.index'))->assertForbidden();
    }
}
