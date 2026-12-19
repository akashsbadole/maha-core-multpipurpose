<?php

namespace App\Broker\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Broker\Models\Deal;
use App\Broker\Models\Lead;
use App\Broker\Models\Property;
use App\Broker\Services\DealService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class DealController extends Controller
{
    public function index(): View
    {
        return view('broker.deals.index', [
            'deals' => Deal::with(['lead', 'property', 'party', 'invoice'])->orderByDesc('id')->paginate(50),
        ]);
    }

    public function store(Request $request, Lead $lead, DealService $service): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'property_id' => ['nullable', 'integer', Rule::exists('broker_properties', 'id')->where('tenant_id', $tid)],
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'commission_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
            'due_on' => ['nullable', 'date'],
        ]);

        $property = ! empty($data['property_id']) ? Property::findOrFail($data['property_id']) : null;
        $party = Party::findOrFail($data['party_id']);

        try {
            $service->close($lead, $property, $party, $data['commission_pct'], $data['due_on'] ?? null, $data['commission_amount'] ?? null, $data['gst_rate'] ?? '0');
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('broker.deal_done'));
    }
}
