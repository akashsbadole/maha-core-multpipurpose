<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Services\SupportService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __construct(private SupportService $support) {}

    public function index(): View
    {
        $tenantId = app(TenantContext::class)->id();
        $tickets = $this->support->tenantTickets((int) $tenantId);

        return view('support.index', compact('tickets'));
    }

    public function create(): View
    {
        return view('support.create', [
            'categories' => SupportTicket::CATEGORIES,
            'priorities' => SupportTicket::PRIORITIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(SupportTicket::CATEGORIES)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = $this->support->create($request->user(), $data);

        return redirect()->route('support.show', $ticket)->with('status', __('support.sent'));
    }

    public function show(int $id): View
    {
        $ticket = $this->find($id);
        $this->support->markTenantRead($ticket);
        $ticket->load(['replies.author', 'creator']);

        return view('support.show', compact('ticket'));
    }

    public function reply(Request $request, int $id): RedirectResponse
    {
        $ticket = $this->find($id);
        abort_if($ticket->status === 'closed', 422);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $this->support->tenantReply($ticket, $request->user(), $data['body']);

        return redirect()->route('support.show', $ticket)->with('status', __('support.sent'));
    }

    public function close(int $id): RedirectResponse
    {
        $this->support->close($this->find($id));

        return redirect()->route('support.show', $id)->with('status', __('support.closed'));
    }

    public function reopen(int $id): RedirectResponse
    {
        $this->support->reopen($this->find($id));

        return redirect()->route('support.show', $id)->with('status', __('support.reopened'));
    }

    private function find(int $id): SupportTicket
    {
        return $this->support->findForTenant($id, (int) app(TenantContext::class)->id());
    }
}
