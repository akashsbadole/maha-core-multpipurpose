<?php

namespace App\Services;

use App\Models\SupportReply;
use App\Models\SupportTicket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;

class SupportService
{
    public function create(User $user, array $data): SupportTicket
    {
        $tenantId = app(TenantContext::class)->id();

        $ticket = SupportTicket::create([
            'tenant_id' => $tenantId,
            'created_by' => $user->id,
            'subject' => $data['subject'],
            'category' => $data['category'] ?? 'general',
            'priority' => $data['priority'] ?? 'normal',
            'status' => 'open',
            'last_reply_at' => now(),
            'tenant_read_at' => now(),
        ]);

        $ticket->replies()->create([
            'author_type' => 'tenant',
            'user_id' => $user->id,
            'body' => $data['body'],
            'is_internal_note' => false,
        ]);

        return $ticket->fresh();
    }

    public function tenantReply(SupportTicket $ticket, User $user, string $body): SupportReply
    {
        $reply = $ticket->replies()->create([
            'author_type' => 'tenant',
            'user_id' => $user->id,
            'body' => $body,
            'is_internal_note' => false,
        ]);

        $ticket->update([
            'status' => 'open',
            'last_reply_at' => now(),
            'admin_read_at' => null,
            'tenant_read_at' => now(),
            'closed_at' => null,
        ]);

        return $reply;
    }

    public function adminReply(SupportTicket $ticket, User $admin, string $body, bool $internal = false): SupportReply
    {
        $reply = $ticket->replies()->create([
            'author_type' => 'admin',
            'user_id' => $admin->id,
            'body' => $body,
            'is_internal_note' => $internal,
        ]);

        if ($internal) {
            $ticket->update(['last_reply_at' => now(), 'admin_read_at' => now()]);
        } else {
            $ticket->update([
                'status' => 'answered',
                'last_reply_at' => now(),
                'tenant_read_at' => null,
                'admin_read_at' => now(),
            ]);
        }

        return $reply;
    }

    public function close(SupportTicket $ticket): void
    {
        $ticket->update(['status' => 'closed', 'closed_at' => now()]);
    }

    public function reopen(SupportTicket $ticket): void
    {
        $ticket->update(['status' => 'open', 'closed_at' => null]);
    }

    public function markTenantRead(SupportTicket $ticket): void
    {
        $ticket->update(['tenant_read_at' => now()]);
    }

    public function markAdminRead(SupportTicket $ticket): void
    {
        $ticket->update(['admin_read_at' => now()]);
    }

    public function tenantTickets(int $tenantId): Collection
    {
        return SupportTicket::with('creator')->where('tenant_id', $tenantId)
            ->orderByDesc('last_reply_at')->orderByDesc('id')->get();
    }

    public function tenantUnreadCount(int $tenantId): int
    {
        return SupportTicket::where('tenant_id', $tenantId)
            ->where('status', 'answered')
            ->where(function ($q) {
                $q->whereNull('tenant_read_at')->orWhereColumn('tenant_read_at', '<', 'last_reply_at');
            })->count();
    }

    public function adminOpenCount(): int
    {
        return SupportTicket::where('status', 'open')
            ->where(function ($q) {
                $q->whereNull('admin_read_at')->orWhereColumn('admin_read_at', '<', 'last_reply_at');
            })->count();
    }

    public function findForTenant(int $id, int $tenantId): SupportTicket
    {
        return SupportTicket::where('id', $id)->where('tenant_id', $tenantId)->firstOrFail();
    }
}
