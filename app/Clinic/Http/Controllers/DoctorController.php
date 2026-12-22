<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(): View
    {
        $doctors = Doctor::with('department')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(50);

        return view('clinic.doctors.index', ['doctors' => $doctors]);
    }

    public function create(): View
    {
        return view('clinic.doctors.form', [
            'doctor' => null,
            'departments' => Department::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['photo_path'] = $this->storePhoto($request);
        Doctor::create($data);

        return redirect()->route('clinic.doctors.index')->with('status', __('clinic.doctor_saved'));
    }

    public function edit(Doctor $doctor): View
    {
        return view('clinic.doctors.form', [
            'doctor' => $doctor,
            'departments' => Department::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->boolean('remove_photo') && $doctor->photo_path) {
            Storage::disk('local')->delete($doctor->photo_path);
            $data['photo_path'] = null;
        }

        if ($request->hasFile('photo')) {
            $new = $this->storePhoto($request);
            if ($new && $doctor->photo_path) {
                Storage::disk('local')->delete($doctor->photo_path);
            }
            $data['photo_path'] = $new;
        }

        $doctor->update($data);

        return redirect()->route('clinic.doctors.index')->with('status', __('clinic.doctor_saved'));
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        if ($doctor->appointments()->exists() || $doctor->visits()->exists()) {
            return back()->with('error', __('clinic.doctor_delete_blocked'));
        }

        if ($doctor->photo_path) {
            Storage::disk('local')->delete($doctor->photo_path);
        }
        $doctor->delete();

        return redirect()->route('clinic.doctors.index')->with('status', __('clinic.doctor_deleted'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $tenantId = app(TenantContext::class)->id();
        $data = $request->validate([
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:150'],
            'specialization' => ['nullable', 'string', 'max:150'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'registration_no' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:190'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'availability' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $nullable = static fn (string $key): ?string => filled($data[$key] ?? null) ? trim((string) $data[$key]) : null;

        return [
            'department_id' => isset($data['department_id']) ? (int) $data['department_id'] : null,
            'name' => trim($data['name']),
            'specialization' => $nullable('specialization'),
            'qualification' => $nullable('qualification'),
            'registration_no' => $nullable('registration_no'),
            'phone' => $nullable('phone'),
            'email' => $nullable('email'),
            'experience_years' => isset($data['experience_years']) && $data['experience_years'] !== '' ? (int) $data['experience_years'] : null,
            'consultation_fee_paise' => Money::toPaise($data['consultation_fee'] ?? 0),
            'bio' => $nullable('bio'),
            'availability' => $nullable('availability'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }
        $tenantId = app(TenantContext::class)->id();

        return $request->file('photo')->store('clinic/doctors/'.$tenantId, 'local');
    }
}
