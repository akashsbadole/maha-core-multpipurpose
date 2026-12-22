<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Services\AppointmentService;
use App\Clinic\Services\ClinicRule;
use App\Clinic\Services\PatientService;
use App\Clinic\Support\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Support\Phone;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function today(Request $request): View
    {
        $date = $request->query('date');
        $date = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false ? $date : today()->toDateString();

        $appointments = Appointment::with('patient.party', 'visits', 'doctor', 'department')
            ->whereDate('appointment_date', $date)
            ->orderBy('token')
            ->get();

        return view('clinic.today', [
            'appointments' => $appointments,
            'date' => $date,
            'doctors' => $this->activeDoctors(),
            'departments' => $this->activeDepartments(),
        ]);
    }

    public function store(Request $request, AppointmentService $appointments, PatientService $patients, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['nullable', 'integer', Rule::exists('patients', 'id')->where('tenant_id', $tenants->id())],
            'new_name' => ['required_without:patient_id', 'nullable', 'string', 'max:120'],
            'new_phone' => ['nullable', 'string', 'max:20'],
            'new_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'new_sex' => ['nullable', Rule::in(Patient::SEX)],
            'new_allergies' => ['nullable', 'string', 'max:500'],
            'doctor_id' => ['nullable', 'integer', Rule::exists('doctors', 'id')->where('tenant_id', $tenants->id())->where('is_active', true)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $tenants->id())->where('is_active', true)],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['nullable', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $phone = null;
        if (empty($data['patient_id']) && filled($data['new_phone'] ?? null)) {
            $phone = Phone::normalize($data['new_phone']);
            if ($phone === null) {
                throw ValidationException::withMessages(['new_phone' => __('messages.phone_invalid')]);
            }
        }

        $appointment = DB::transaction(function () use ($data, $phone, $appointments, $patients) {
            $patient = filled($data['patient_id'] ?? null)
                ? Patient::findOrFail($data['patient_id'])
                : $patients->create(
                    trim($data['new_name']), $phone,
                    isset($data['new_age']) ? (int) $data['new_age'] : null,
                    $data['new_sex'] ?? null, null, $data['new_allergies'] ?? null,
                );

            return $appointments->book(
                $patient,
                $data['appointment_date'],
                $data['time'] ?? null,
                $data['reason'] ?? null,
                isset($data['doctor_id']) ? (int) $data['doctor_id'] : null,
                isset($data['department_id']) ? (int) $data['department_id'] : null,
            );
        });

        return redirect()->route('clinic.today', ['date' => $appointment->appointment_date->toDateString()])
            ->with('status', __('clinic.booked', ['token' => $appointment->token]));
    }

    public function edit(Appointment $appointment): View|RedirectResponse
    {
        if (! AppointmentStatus::canConsult($appointment->status) || Visit::where('appointment_id', $appointment->id)->exists()) {
            return redirect()->route('clinic.today', ['date' => $appointment->appointment_date->toDateString()])
                ->with('error', __('clinic.rule_cannot_reschedule'));
        }

        $appointment->load('patient.party', 'doctor', 'department');

        return view('clinic.appointments.edit', [
            'appointment' => $appointment,
            'doctors' => $this->activeDoctors(),
            'departments' => $this->activeDepartments(),
        ]);
    }

    public function update(Request $request, Appointment $appointment, AppointmentService $appointments): RedirectResponse
    {
        if (empty($request->input('appointment_date')) && filled($request->input('date'))) {
            $request->merge(['appointment_date' => $request->input('date')]);
        }
        if (empty($request->input('reason')) && filled($request->input('notes'))) {
            $request->merge(['reason' => $request->input('notes')]);
        }

        $tenantId = app(TenantContext::class)->id();
        $data = $request->validate([
            'doctor_id' => ['nullable', 'integer', Rule::exists('doctors', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['nullable', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $assign = [];
        if ($request->exists('doctor_id')) {
            $assign['doctor_id'] = isset($data['doctor_id']) ? (int) $data['doctor_id'] : null;
        }
        if ($request->exists('department_id')) {
            $assign['department_id'] = isset($data['department_id']) ? (int) $data['department_id'] : null;
        }

        try {
            $appointment = $appointments->reschedule(
                $appointment,
                $data['appointment_date'],
                $data['time'] ?? null,
                $data['reason'] ?? null,
                $assign,
            );
        } catch (ClinicRule $e) {
            return back()->withInput()->with('error', __('clinic.rule_' . $e->key));
        }

        return redirect()->route('clinic.today', ['date' => $appointment->appointment_date->toDateString()])
            ->with('status', __('clinic.appointment_rescheduled', ['token' => $appointment->token]));
    }

    public function status(Request $request, Appointment $appointment, AppointmentService $appointments): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['arrived', 'cancelled', 'no_show'])]]);

        try {
            $appointments->changeStatus($appointment, $data['status']);
        } catch (ClinicRule $e) {
            return back()->with('error', __('clinic.rule_' . $e->key));
        }

        return back();
    }

    private function activeDoctors()
    {
        return Doctor::with('department')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function activeDepartments()
    {
        return Department::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
