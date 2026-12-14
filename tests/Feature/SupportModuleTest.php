<?php

namespace Tests\Feature;

use App\Models\SupportReply;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SupportService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupportModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private User $viewer;

    private User $superAdmin;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->makeTenant('Support Shop', 'retail');
        $this->owner = $this->makeUser($this->tenant, 'owner', 'Owner One');
        $this->viewer = $this->makeUser($this->tenant, 'viewer', 'Viewer One');
        $this->superAdmin = $this->makeUser(null, 'super_admin', 'Platform Super');
        app(TenantContext::class)->set($this->tenant);
    }

    private function makeTenant(string $name, string $type): Tenant
    {
        return Tenant::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.(++$this->seq).'-'.Str::lower(Str::random(4)),
            'business_type' => $type,
        ]);
    }

    private function makeUser(?Tenant $tenant, string $role, string $name): User
    {
        return User::create([
            'tenant_id' => $tenant?->id,
            'name' => $name,
            'phone' => '91'.(9850000000 + (++$this->seq) * 7),
            'role' => $role,
            'password' => 'secret-pass-1',
            'is_active' => true,
        ]);
    }

    private function makeTicket(): SupportTicket
    {
        return app(SupportService::class)->create($this->owner, [
            'subject' => 'Bill print problem',
            'category' => 'bug',
            'priority' => 'normal',
            'body' => 'Printer is not working.',
        ]);
    }

    public function test_tenant_creates_ticket_and_admin_replies_flow(): void
    {
        $svc = app(SupportService::class);
        $ticket = $this->makeTicket();

        $this->assertSame('open', $ticket->status);
        $this->assertSame(1, $ticket->replies()->count());
        $this->assertSame(1, $svc->adminOpenCount());

        $svc->adminReply($ticket, $this->superAdmin, 'Please restart printer.');
        $ticket->refresh();
        $this->assertSame('answered', $ticket->status);
        $this->assertSame(1, $svc->tenantUnreadCount($this->tenant->id));

        $svc->markTenantRead($ticket);
        $this->assertSame(0, $svc->tenantUnreadCount($this->tenant->id));

        $svc->tenantReply($ticket, $this->owner, 'Still not working.');
        $this->assertSame('open', $ticket->refresh()->status);
        $this->assertSame(3, $ticket->replies()->count());
    }

    public function test_internal_note_hidden_from_tenant_and_status_unchanged(): void
    {
        $svc = app(SupportService::class);
        $ticket = $this->makeTicket();
        $svc->adminReply($ticket, $this->superAdmin, 'Checking internally.', true);

        $this->assertSame('open', $ticket->refresh()->status);
        $this->assertSame(1, $ticket->visibleReplies()->count());
        $this->assertSame(2, $ticket->replies()->count());

        $this->actingAs($this->owner)->get(route('support.show', $ticket->id))
            ->assertOk()->assertDontSee('Checking internally.');
    }

    public function test_http_create_viewer_can_raise_and_cross_tenant_404(): void
    {
        $this->actingAs($this->viewer)->post(route('support.store'), [
            'subject' => 'How to add GSTIN?',
            'category' => 'how_to',
            'priority' => 'low',
            'body' => 'Where is GSTIN entered?',
        ])->assertRedirect();

        $this->assertSame(1, SupportTicket::where('tenant_id', $this->tenant->id)->count());

        $otherTenant = $this->makeTenant('Other Shop', 'retail');
        $otherOwner = $this->makeUser($otherTenant, 'owner', 'Other Owner');
        $ticket = $this->makeTicket();

        $this->actingAs($otherOwner)->get(route('support.show', $ticket->id))->assertNotFound();
        $this->actingAs($otherOwner)->post(route('support.replies.store', $ticket->id), ['body' => 'hi'])->assertNotFound();
    }

    public function test_admin_pages_and_tenant_blocked_from_admin(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->superAdmin)->get(route('admin.support.index'))->assertOk()->assertSee('Bill print problem');
        $this->actingAs($this->superAdmin)->get(route('admin.support.show', $ticket))->assertOk()->assertSee('Printer is not working.');

        $this->actingAs($this->owner)->get(route('admin.support.index'))->assertForbidden();
    }

    public function test_close_and_reopen(): void
    {
        $svc = app(SupportService::class);
        $ticket = $this->makeTicket();
        $svc->close($ticket);
        $this->assertSame('closed', $ticket->refresh()->status);
        $this->assertNotNull($ticket->closed_at);

        $svc->reopen($ticket);
        $this->assertSame('open', $ticket->refresh()->status);
        $this->assertSame(1, SupportReply::where('ticket_id', $ticket->id)->where('author_type', 'tenant')->count());
    }
}
