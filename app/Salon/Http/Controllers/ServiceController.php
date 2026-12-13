<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Salon\Models\SalonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        return view('salon.services.index', ['services' => SalonService::orderBy('name')->paginate(50)]);
    }

    public function create(): View
    {
        return view('salon.services.form', ['service' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        SalonService::create($this->validated($request));

        return redirect()->route('salon.services.index')->with('status', __('messages.saved'));
    }

    public function edit(SalonService $service): View
    {
        return view('salon.services.form', ['service' => $service]);
    }

    public function update(Request $request, SalonService $service): RedirectResponse
    {
        $service->update($this->validated($request));

        return redirect()->route('salon.services.index')->with('status', __('messages.saved'));
    }

    public function destroy(SalonService $service): RedirectResponse
    {
        if ($service->lines()->exists()) {
            return back()->with('error', __('salon.service_delete_blocked'));
        }
        $service->delete();

        return redirect()->route('salon.services.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'duration_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'price' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'duration_minutes' => (int) $data['duration_minutes'],
            'price_paise' => Money::toPaise($data['price']),
            'gst_rate' => $data['gst_rate'] ?? '0',
            'active' => $request->boolean('active'),
        ];
    }
}
