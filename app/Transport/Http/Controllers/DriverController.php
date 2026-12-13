<?php

namespace App\Transport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Transport\Models\Driver;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(): View
    {
        return view('transport.drivers.index', [
            'drivers' => Driver::orderBy('name')->withCount('trips')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('transport.drivers.form', ['driver' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Driver::create($this->validated($request));

        return redirect()->route('transport.drivers.index')->with('status', __('messages.saved'));
    }

    public function edit(Driver $driver): View
    {
        return view('transport.drivers.form', ['driver' => $driver]);
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $driver->update($this->validated($request));

        return redirect()->route('transport.drivers.index')->with('status', __('messages.saved'));
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        if ($driver->trips()->exists()) {
            return back()->with('error', __('transport.driver_delete_blocked'));
        }

        try {
            $driver->delete();
        } catch (QueryException) {
            return back()->with('error', __('transport.driver_delete_blocked'));
        }

        return redirect()->route('transport.drivers.index')->with('status', __('messages.saved'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'licence_no' => ['nullable', 'string', 'max:50'],
        ]);
    }
}
