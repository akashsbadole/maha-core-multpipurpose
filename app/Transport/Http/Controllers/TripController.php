<?php

namespace App\Transport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Tenancy\TenantContext;
use App\Transport\Models\Driver;
use App\Transport\Models\Trip;
use App\Transport\Models\TripExpense;
use App\Transport\Models\Vehicle;
use App\Transport\Services\TripService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class TripController extends Controller
{
    public function index(): View
    {
        return view('transport.trips.index', [
            'trips' => Trip::with(['vehicle', 'driver'])->orderByDesc('started_on')->orderByDesc('id')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('transport.trips.form', ['trip' => null] + $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $trip = Trip::create($this->validated($request));

        return redirect()->route('transport.trips.show', $trip)->with('status', __('messages.saved'));
    }

    public function show(Trip $trip, TripService $service): View
    {
        $trip->load(['vehicle', 'driver', 'lrs.consignorParty', 'lrs.invoice', 'expenses']);

        return view('transport.trips.show', [
            'trip' => $trip,
            'profit' => $service->profit($trip),
            'parties' => $this->parties(),
        ]);
    }

    public function edit(Trip $trip): View
    {
        return view('transport.trips.form', ['trip' => $trip] + $this->options());
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $trip->update($this->validated($request));

        return redirect()->route('transport.trips.show', $trip)->with('status', __('messages.saved'));
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        if ($trip->lrs()->exists() || $trip->expenses()->exists()) {
            return back()->with('error', __('transport.trip_delete_blocked'));
        }

        try {
            $trip->delete();
        } catch (QueryException) {
            return back()->with('error', __('transport.trip_delete_blocked'));
        }

        return redirect()->route('transport.trips.index')->with('status', __('messages.saved'));
    }

    public function storeExpense(Request $request, Trip $trip, TripService $service): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(TripExpense::KINDS)],
            'label' => ['required', 'string', 'max:150'],
            'amount_rupees' => ['required', 'numeric', 'min:0.01'],
            'vendor_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'method' => ['nullable', Rule::in(['cash', 'upi', 'bank', 'cheque'])],
            'spent_on' => ['nullable', 'date'],
        ]);

        try {
            $service->expenses(
                $trip,
                $data['kind'],
                $data['label'],
                $data['amount_rupees'],
                $data['vendor_party_id'] ?? null,
                $data['method'] ?? null,
                $data['spent_on'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('transport.trips.show', $trip)->with('status', __('messages.saved'));
    }

    public function storeAdvance(Request $request, Trip $trip, TripService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount_rupees' => ['required', 'numeric', 'min:0.01'],
            'method' => ['nullable', Rule::in(['cash', 'upi', 'bank', 'cheque'])],
            'paid_on' => ['nullable', 'date'],
        ]);

        try {
            $service->driverAdvance($trip, $data['amount_rupees'], $data['method'] ?? null, $data['paid_on'] ?? null);
        } catch (InvalidArgumentException) {
            return back()->withInput()->with('error', __('transport.no_driver_on_trip'));
        }

        return redirect()->route('transport.trips.show', $trip)->with('status', __('transport.advance_paid'));
    }

    /** @return array<string,mixed> */
    private function options(): array
    {
        return [
            'vehicles' => Vehicle::ordered()->get(['id', 'registration', 'kind']),
            'drivers' => Driver::orderBy('name')->get(['id', 'name', 'phone']),
        ];
    }

    private function parties()
    {
        return Party::orderBy('name')->get(['id', 'name', 'phone']);
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $tenantId = app(TenantContext::class)->id();

        return $request->validate([
            'vehicle_id' => ['required', 'integer', Rule::exists('transport_vehicles', 'id')->where('tenant_id', $tenantId)],
            'driver_id' => ['nullable', 'integer', Rule::exists('transport_drivers', 'id')->where('tenant_id', $tenantId)],
            'started_on' => ['required', 'date'],
            'status' => ['required', Rule::in(Trip::STATUSES)],
            'route_note' => ['nullable', 'string', 'max:255'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
            'fuel_litres' => ['nullable', 'numeric', 'min:0'],
        ]);
    }
}
