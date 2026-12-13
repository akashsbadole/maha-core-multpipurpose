<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Support\Money;
use App\Salon\Models\JobCard;
use App\Salon\Services\JobCardService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobCardController extends Controller
{
    public function __construct(private readonly JobCardService $service)
    {
    }

    public function index(): View
    {
        return view('salon.jobcards.index', [
            'jobCards' => JobCard::with('party')->orderByDesc('received_on')->orderByDesc('id')->paginate(50),
            'uncollected' => $this->service->uncollected(),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'item_desc' => ['required', 'string', 'max:255'],
            'received_on' => ['required', 'date'],
            'estimate' => ['nullable', 'numeric', 'min:0'],
            'warranty_until' => ['nullable', 'date'],
        ]);

        JobCard::create([
            'party_id' => $data['party_id'],
            'item_desc' => trim($data['item_desc']),
            'received_on' => $data['received_on'],
            'estimate_paise' => Money::toPaise($data['estimate'] ?? 0),
            'warranty_until' => $data['warranty_until'] ?? null,
            'status' => 'received',
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function approve(JobCard $jobCard): RedirectResponse
    {
        $this->service->approve($jobCard);

        return back()->with('status', __('messages.saved'));
    }

    public function ready(JobCard $jobCard): RedirectResponse
    {
        $this->service->markReady($jobCard);

        return back()->with('status', __('messages.saved'));
    }

    public function deliver(Request $request, JobCard $jobCard): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'collect' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(['cash', 'upi', 'bank', 'cheque'])],
        ]);

        $this->service->deliver($jobCard, $data['amount'], $data['collect'] ?? 0, $data['method'] ?? 'cash');

        return back()->with('status', __('salon.delivered'));
    }
}
