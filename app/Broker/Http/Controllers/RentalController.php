<?php

namespace App\Broker\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Support\Money;
use App\Broker\Models\Property;
use App\Broker\Models\Rental;
use App\Broker\Services\RentalService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function index(): View
    {
        $rentals = Rental::with(['property', 'tenantParty'])->orderByDesc('id')->paginate(50);

        return view('broker.rentals.index', [
            'rentals' => $rentals,
            'due' => $rentals->getCollection()->filter(fn (Rental $r) => $r->isDue()),
            'properties' => Property::orderBy('title')->get(),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'property_id' => ['required', 'integer', Rule::exists('broker_properties', 'id')->where('tenant_id', $tid)],
            'tenant_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'starts_on' => ['nullable', 'date'],
        ]);

        Rental::create([
            'property_id' => $data['property_id'],
            'tenant_party_id' => $data['tenant_party_id'],
            'monthly_rent_paise' => Money::toPaise($data['monthly_rent']),
            'gst_rate' => $data['gst_rate'] ?? '0',
            'due_day' => $data['due_day'],
            'starts_on' => $data['starts_on'] ?? null,
            'active' => true,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function pay(Request $request, Rental $rental, RentalService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        $service->recordRentPayment($rental, $data['amount'], $data['method'], $data['paid_on']);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Rental $rental): RedirectResponse
    {
        $rental->update(['active' => false]);

        return back()->with('status', __('messages.saved'));
    }
}
