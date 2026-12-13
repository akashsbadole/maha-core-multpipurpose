<?php

namespace App\Broker\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Broker\Models\Lead;
use App\Broker\Models\Visit;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function index(): View
    {
        return view('broker.visits.index', [
            'visits' => Visit::with(['lead', 'property'])->whereDate('scheduled_at', today())->orderBy('scheduled_at')->get(),
        ]);
    }

    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'property_id' => ['required', 'integer', Rule::exists('broker_properties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'scheduled_at' => ['required', 'date'],
        ]);

        $lead->visits()->create($data);
        if ($lead->stage === 'new' || $lead->stage === 'contacted') {
            $lead->update(['stage' => 'visit_scheduled']);
        }

        return back()->with('status', __('messages.saved'));
    }

    public function feedback(Request $request, Visit $visit): RedirectResponse
    {
        $data = $request->validate([
            'feedback' => ['required', 'string', 'max:2000'],
            'visited' => ['nullable', 'boolean'],
        ]);

        $visit->update([
            'feedback' => trim($data['feedback']),
            'visited_at' => $request->boolean('visited') ? now() : $visit->visited_at,
        ]);
        if ($request->boolean('visited') && in_array($visit->lead->stage, ['visit_scheduled', 'contacted', 'new'], true)) {
            $visit->lead->update(['stage' => 'visited']);
        }

        return back()->with('status', __('messages.saved'));
    }
}
