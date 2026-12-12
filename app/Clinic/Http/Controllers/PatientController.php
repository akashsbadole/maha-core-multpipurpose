<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Support\PatientAge;
use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Services\LedgerService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function show(Patient $patient, LedgerService $ledger): View
    {
        $patient->load('party');

        return view('clinic.patients.show', [
            'patient' => $patient,
            'visits' => Visit::where('patient_id', $patient->id)->latest('visited_on')->latest('id')->get(),
            'due' => $ledger->balance($patient->party),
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
        ]);

        if (filled($data['phone'] ?? null) && Phone::normalize($data['phone']) === null) {
            throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
        }

        Party::whereKey($patient->party_id)->firstOrFail()->update([
            'name' => trim($data['name']), 'phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null,
        ]);

        $patient->update([
            'birth_year' => isset($data['age']) ? PatientAge::birthYearFromAge((int) $data['age'], (int) now()->format('Y')) : null,
            'sex' => $data['sex'] ?? null,
            'allergies' => $data['allergies'] ?? null,
        ]);

        return redirect()->route('clinic.patients.show', $patient)->with('status', __('messages.saved'));
    }
}
