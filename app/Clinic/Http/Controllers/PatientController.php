<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Services\PatientService;
use App\Clinic\Support\PatientAge;
use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Services\LedgerService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $patients = Patient::with('party')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $query->whereHas('party', fn ($p) => $p->where('name', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('clinic.patients.index', ['patients' => $patients, 'q' => $q]);
    }

    public function create(): View
    {
        return view('clinic.patients.create');
    }

    public function store(Request $request, PatientService $patients): RedirectResponse
    {
        // Canonical patient fields; the booking-form aliases (new_*) are accepted too.
        $data = Validator::make([
            'name' => $request->input('name', $request->input('new_name')),
            'phone' => $request->input('phone', $request->input('new_phone')),
            'age' => $request->input('age', $request->input('new_age')),
            'sex' => $request->input('sex', $request->input('new_sex')),
            'address' => $request->input('address'),
            'allergies' => $request->input('allergies', $request->input('new_allergies')),
            'blood_group' => $request->input('blood_group'),
            'emergency_contact_name' => $request->input('emergency_contact_name'),
            'emergency_contact_phone' => $request->input('emergency_contact_phone'),
        ], [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'sex' => ['nullable', Rule::in(Patient::SEX)],
            'address' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'blood_group' => ['nullable', Rule::in(Patient::BLOOD_GROUPS)],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
        ])->validate();

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']);
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
            }
        }

        $data['phone'] = $phone;
        $patient = $patients->createPatient($data);

        return redirect()->route('clinic.patients.show', $patient)->with('status', __('clinic.patient_created'));
    }

    public function show(Patient $patient, LedgerService $ledger): View
    {
        $patient->load('party');

        return view('clinic.patients.show', [
            'patient' => $patient,
            'visits' => Visit::where('patient_id', $patient->id)->latest('visited_on')->latest('id')->get(),
            'appointments' => $patient->appointments()->with('visits', 'doctor', 'department')->orderByDesc('appointment_date')->orderByDesc('token')->get(),
            'due' => $ledger->balance($patient->party),
            'doctors' => Doctor::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function edit(Patient $patient): View
    {
        return view('clinic.patients.edit', ['patient' => $patient->load('party')]);
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'sex' => ['nullable', Rule::in(Patient::SEX)],
            'address' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'blood_group' => ['nullable', Rule::in(Patient::BLOOD_GROUPS)],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
        ]);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']);
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
            }
        }

        DB::transaction(function () use ($data, $phone, $patient) {
            Party::whereKey($patient->party_id)->firstOrFail()->update([
                'name' => trim($data['name']), 'phone' => $phone, 'address' => $data['address'] ?? null,
            ]);

            $patient->update([
                'birth_year' => isset($data['age']) ? PatientAge::birthYearFromAge((int) $data['age'], (int) now()->format('Y')) : null,
                'sex' => $data['sex'] ?? null,
                'allergies' => $data['allergies'] ?? null,
                'blood_group' => $data['blood_group'] ?? null,
                'emergency_contact_name' => filled($data['emergency_contact_name'] ?? null) ? trim((string) $data['emergency_contact_name']) : null,
                'emergency_contact_phone' => filled($data['emergency_contact_phone'] ?? null) ? trim((string) $data['emergency_contact_phone']) : null,
            ]);
        });

        return redirect()->route('clinic.patients.show', $patient)->with('status', __('messages.saved'));
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        if ($patient->appointments()->exists() || $patient->visits()->exists()) {
            return back()->with('error', __('clinic.patient_has_history'));
        }

        // Only the patient row goes; the party (billing) record remains.
        $patient->delete();

        return redirect()->route('clinic.patients.index')->with('status', __('clinic.patient_deleted'));
    }
}
