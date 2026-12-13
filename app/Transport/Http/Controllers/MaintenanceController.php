<?php

namespace App\Transport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Transport\Models\Vehicle;
use App\Transport\Models\VehicleMaintenance;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(): View
    {
        return view('transport.maintenance.index', [
            'records' => VehicleMaintenance::with('vehicle')->orderByDesc('on_date')->orderByDesc('id')->paginate(50),
            'vehicles' => Vehicle::active()->orderBy('registration')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'integer', Rule::exists('transport_vehicles', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'on_date' => ['required', 'date'],
            'kind' => ['required', Rule::in(VehicleMaintenance::KINDS)],
            'label' => ['required', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        VehicleMaintenance::create([
            'vehicle_id' => $data['vehicle_id'],
            'on_date' => $data['on_date'],
            'kind' => $data['kind'],
            'label' => trim($data['label']),
            'cost_paise' => Money::toPaise($data['cost']),
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(VehicleMaintenance $maintenance): RedirectResponse
    {
        $maintenance->delete();

        return back()->with('status', __('messages.saved'));
    }
}
