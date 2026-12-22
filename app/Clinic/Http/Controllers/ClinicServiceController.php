<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\ClinicService;
use App\Clinic\Models\Department;
use App\Http\Controllers\Controller;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClinicServiceController extends Controller
{
    public function index(): View
    {
        $services = ClinicService::with('department')
            ->withCount('visitServices')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(50);

        return view('clinic.services.index', ['services' => $services]);
    }

    public function create(): View
    {
        return view('clinic.services.form', [
            'service' => null,
            'departments' => Department::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ClinicService::create($this->validated($request));

        return redirect()->route('clinic.services.index')->with('status', __('clinic.service_saved'));
    }

    public function edit(ClinicService $service): View
    {
        return view('clinic.services.form', [
            'service' => $service,
            'departments' => Department::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, ClinicService $service): RedirectResponse
    {
        $service->update($this->validated($request));

        return redirect()->route('clinic.services.index')->with('status', __('clinic.service_saved'));
    }

    public function destroy(ClinicService $service): RedirectResponse
    {
        if ($service->visitServices()->exists()) {
            return back()->with('error', __('clinic.service_delete_blocked'));
        }

        $service->delete();

        return redirect()->route('clinic.services.index')->with('status', __('clinic.service_deleted'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $tenantId = app(TenantContext::class)->id();
        $data = $request->validate([
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [
            'department_id' => isset($data['department_id']) ? (int) $data['department_id'] : null,
            'name' => trim($data['name']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'price_paise' => Money::toPaise($data['price']),
            'gst_rate' => (string) ($data['gst_rate'] ?? '0'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
