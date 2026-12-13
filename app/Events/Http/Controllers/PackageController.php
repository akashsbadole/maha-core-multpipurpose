<?php

namespace App\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Events\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        return view('events.packages.index', ['packages' => Package::orderBy('name')->paginate(50)]);
    }

    public function create(): View
    {
        return view('events.packages.form', ['package' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Package::create($this->validated($request));

        return redirect()->route('events.packages.index')->with('status', __('messages.saved'));
    }

    public function edit(Package $package): View
    {
        return view('events.packages.form', ['package' => $package]);
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $package->update($this->validated($request));

        return redirect()->route('events.packages.index')->with('status', __('messages.saved'));
    }

    public function destroy(Package $package): RedirectResponse
    {
        $package->delete();

        return redirect()->route('events.packages.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'kind' => ['required', Rule::in(Package::KINDS)],
            'price' => ['required', 'numeric', 'min:0'],
            'includes' => ['nullable', 'string', 'max:2000'],
            'active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'kind' => $data['kind'],
            'price_paise' => Money::toPaise($data['price']),
            'includes' => $data['includes'] ?? null,
            'active' => $request->boolean('active'),
        ];
    }
}
