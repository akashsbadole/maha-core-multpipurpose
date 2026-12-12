<?php

namespace App\Society\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Society\Models\Complaint;
use App\Society\Models\Flat;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $complaints = Complaint::with('flat')
            ->when(in_array($status, Complaint::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('society.complaints.index', ['complaints' => $complaints, 'status' => $status]);
    }

    public function create(): View
    {
        return view('society.complaints.create', ['flats' => Flat::ordered()->get()]);
    }

    public function store(Request $request, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'flat_id' => ['nullable', 'integer', Rule::exists('flats', 'id')->where('tenant_id', $tenants->id())],
            'category' => ['required', Rule::in(Complaint::CATEGORIES)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        Complaint::create($data + ['status' => 'open']);

        return redirect()->route('society.complaints.index')->with('status', __('messages.saved'));
    }

    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Complaint::STATUSES)],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $complaint->update([
            'status' => $data['status'],
            'resolution_note' => $data['resolution_note'] ?? $complaint->resolution_note,
            'resolved_at' => $data['status'] === 'resolved' ? now() : null,
        ]);

        return back()->with('status', __('messages.saved'));
    }
}
