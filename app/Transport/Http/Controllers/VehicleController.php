<?php

namespace App\Transport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Transport\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(): View
    {
        return view('transport.vehicles.index', [
            'vehicles' => Vehicle::ordered()->withCount('trips')->paginate(50),
            'alerts' => \App\Transport\Support\DocExpiry::alerts(Vehicle::all(), today()->toDateString()),
        ]);
    }

    public function create(): View
    {
        return view('transport.vehicles.form', ['vehicle' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            Vehicle::create($this->validated($request));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['registration' => __('transport.vehicle_exists')]);
        }

        return redirect()->route('transport.vehicles.index')->with('status', __('messages.saved'));
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('transport.vehicles.form', ['vehicle' => $vehicle]);
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        try {
            $vehicle->update($this->validated($request, $vehicle));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['registration' => __('transport.vehicle_exists')]);
        }

        return redirect()->route('transport.vehicles.index')->with('status', __('messages.saved'));
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->trips()->exists()) {
            return back()->with('error', __('transport.vehicle_delete_blocked'));
        }

        try {
            $vehicle->delete();
        } catch (QueryException) {
            return back()->with('error', __('transport.vehicle_delete_blocked'));
        }

        return redirect()->route('transport.vehicles.index')->with('status', __('messages.saved'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Vehicle $current = null): array
    {
        $data = $request->validate([
            'registration' => ['required', 'string', 'max:20'],
            'kind' => ['nullable', 'string', 'max:80'],
            'insurance_on' => ['nullable', 'date'],
            'fitness_on' => ['nullable', 'date'],
            'permit_on' => ['nullable', 'date'],
            'puc_on' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
        ]);

        $registration = strtoupper(trim($data['registration']));

        $exists = Vehicle::where('registration', $registration)
            ->when($current, fn ($q) => $q->where('id', '<>', $current->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['registration' => __('transport.vehicle_exists')]);
        }

        return [
            'registration' => $registration,
            'kind' => $data['kind'] ?? null,
            'insurance_on' => $data['insurance_on'] ?? null,
            'fitness_on' => $data['fitness_on'] ?? null,
            'permit_on' => $data['permit_on'] ?? null,
            'puc_on' => $data['puc_on'] ?? null,
            'active' => $request->boolean('active'),
        ];
    }
}
