<?php

namespace App\Broker\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Support\Money;
use App\Support\WhatsAppLink;
use App\Broker\Models\Lead;
use App\Broker\Models\Property;
use App\Broker\Services\LeadService;
use App\Broker\Support\LeadMatch;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class LeadController extends Controller
{
    public function __construct(private readonly LeadService $leads)
    {
    }

    public function index(): View
    {
        return view('broker.leads.index', [
            'leads' => Lead::orderByDesc('id')->paginate(50),
            'dueCount' => Lead::due(today()->toDateString())->count(),
        ]);
    }

    public function followups(): View
    {
        $today = today()->toDateString();
        $due = Lead::due($today)->orderBy('next_follow_up_on')->get();

        $wa = fn (Lead $lead) => WhatsAppLink::to($lead->phone, __('broker.followup_msg', [
            'name' => $lead->name,
        ], 'mr'));

        return view('broker.followups', [
            'overdue' => $due->filter(fn ($l) => $l->next_follow_up_on?->toDateString() < $today),
            'today' => $due->filter(fn ($l) => $l->next_follow_up_on?->toDateString() === $today),
            'wa' => $wa,
        ]);
    }

    public function create(): View
    {
        return view('broker.leads.form', ['lead' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['allow_duplicate'] = $request->boolean('allow_duplicate');

        try {
            $this->leads->create($data);
        } catch (InvalidArgumentException $e) {
            if ($e->getMessage() === 'duplicate_phone') {
                throw ValidationException::withMessages(['phone' => __('broker.duplicate_phone')]);
            }

            throw ValidationException::withMessages(['phone' => $e->getMessage()]);
        }

        return redirect()->route('broker.leads.index')->with('status', __('messages.saved'));
    }

    public function show(Lead $lead): View
    {
        $lead->load(['properties', 'visits.property', 'deals.invoice']);
        $suggested = Property::available()->get()
            ->filter(fn (Property $p) => LeadMatch::fits($lead->toArray(), $p->toArray()))
            ->values();

        return view('broker.leads.show', [
            'lead' => $lead,
            'suggested' => $suggested,
            'properties' => Property::available()->orderBy('title')->get(),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function edit(Lead $lead): View
    {
        return view('broker.leads.form', ['lead' => $lead]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['allow_duplicate']);
        $lead->update($data);

        return redirect()->route('broker.leads.show', $lead)->with('status', __('messages.saved'));
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        if ($lead->deals()->exists()) {
            return back()->with('error', __('broker.lead_delete_blocked'));
        }
        $lead->properties()->detach();
        $lead->visits()->delete();
        $lead->delete();

        return redirect()->route('broker.leads.index')->with('status', __('messages.saved'));
    }

    public function linkProperty(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'property_id' => ['required', 'integer', Rule::exists('broker_properties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
        ]);

        $lead->properties()->syncWithoutDetaching([$data['property_id']]);

        return back()->with('status', __('messages.saved'));
    }

    public function unlinkProperty(Lead $lead, Property $property): RedirectResponse
    {
        abort_unless($property->tenant_id === app(TenantContext::class)->id(), 404);
        $lead->properties()->detach($property->id);

        return back()->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'source' => ['nullable', 'string', 'max:100'],
            'assigned_agent' => ['nullable', 'string', 'max:120'],
            'intent' => ['required', Rule::in(Lead::INTENTS)],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'min:0'],
            'locality' => ['nullable', 'string', 'max:120'],
            'bhk' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'stage' => ['required', Rule::in(Lead::STAGES)],
            'lost_reason' => ['nullable', 'string', 'max:200'],
            'next_follow_up_on' => ['nullable', 'date'],
            'allow_duplicate' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'source' => $data['source'] ?? null,
            'assigned_agent' => $data['assigned_agent'] ?? null,
            'intent' => $data['intent'],
            'budget_min_paise' => isset($data['budget_min']) && $data['budget_min'] !== '' ? Money::toPaise($data['budget_min']) : null,
            'budget_max_paise' => isset($data['budget_max']) && $data['budget_max'] !== '' ? Money::toPaise($data['budget_max']) : null,
            'locality' => $data['locality'] ?? null,
            'bhk' => $data['bhk'] ?? null,
            'notes' => $data['notes'] ?? null,
            'stage' => $data['stage'],
            'lost_reason' => $data['stage'] === 'lost' ? ($data['lost_reason'] ?? null) : null,
            'next_follow_up_on' => $data['next_follow_up_on'] ?? null,
        ];
    }
}
