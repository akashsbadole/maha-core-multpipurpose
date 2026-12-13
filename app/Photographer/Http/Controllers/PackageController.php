<?php

namespace App\Photographer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Photographer\Models\Package;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        return view('photographer.packages.index', [
            'packages' => Package::orderBy('name')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('photographer.packages.form', ['package' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Package::create($this->validated($request));

        return redirect()->route('photographer.packages.index')->with('status', __('messages.saved'));
    }

    public function edit(Package $package): View
    {
        return view('photographer.packages.form', ['package' => $package]);
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $package->update($this->validated($request));

        return redirect()->route('photographer.packages.index')->with('status', __('messages.saved'));
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->bookings()->exists()) {
            return back()->with('error', __('photographer.package_delete_blocked'));
        }

        $package->delete();

        return redirect()->route('photographer.packages.index')->with('status', __('messages.saved'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'includes' => ['nullable', 'string', 'max:5000'],
            'gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'price_paise' => Money::toPaise($data['price'] ?? 0),
            'includes' => $data['includes'] ?? null,
            'gst_rate' => $data['gst_rate'],
            'active' => $request->boolean('active'),
        ];
    }
}
