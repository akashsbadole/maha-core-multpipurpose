<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\SupportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __construct(private SupportService $support) {}

    public function index(Request $request): View
    {
        $query = SupportTicket::with(['tenant', 'creator'])->orderByDesc('last_reply_at')->orderByDesc('id');

        if ($status = (string) $request->query('status', '')) {
            $query->where('status', $status);
        }
        if ($category = (string) $request->query('category', '')) {
            $query->where('category', $category);
        }
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', '%'.$search.'%')
                    ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', '%'.$search.'%'));
            });
        }

        return view('admin.support.index', [
            'tickets' => $query->paginate(25)->withQueryString(),
            'filters' => $request->only(['status', 'category', 'q']),
            'categories' => SupportTicket::CATEGORIES,
            'statuses' => SupportTicket::STATUSES,
        ]);
    }

    public function show(SupportTicket $ticket): View
    {
        $this->support->markAdminRead($ticket);
        $ticket->load(['replies.author', 'tenant', 'creator']);

        return view('admin.support.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_if($ticket->status === 'closed' && ! $request->boolean('internal'), 422);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $this->support->adminReply($ticket, $request->user(), $data['body'], $request->boolean('internal'));

        return redirect()->route('admin.support.show', $ticket)->with('status', __('support.sent'));
    }

    public function close(SupportTicket $ticket): RedirectResponse
    {
        $this->support->close($ticket);

        return redirect()->route('admin.support.show', $ticket)->with('status', __('support.closed'));
    }

    public function reopen(SupportTicket $ticket): RedirectResponse
    {
        $this->support->reopen($ticket);

        return redirect()->route('admin.support.show', $ticket)->with('status', __('support.reopened'));
    }
}
