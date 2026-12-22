<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\ClinicService;
use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Clinic\Models\Visit;
use App\Clinic\Services\ClinicRule;
use App\Clinic\Services\ConsultationService;
use App\Clinic\Support\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function create(Appointment $appointment): View|RedirectResponse
    {
        if (! AppointmentStatus::canConsult($appointment->status)) {
            return redirect()->route('clinic.today', ['date' => $appointment->appointment_date->toDateString()])
                ->with('error', __('clinic.rule_appointment_closed'));
        }

        $appointment->load('patient.party', 'doctor', 'department');

        $lastVisit = Visit::where('fee_paise', '>', 0)->latest('id')->first();
        $defaultFeePaise = (int) ($appointment->doctor?->consultation_fee_paise ?? 0);
        if ($defaultFeePaise <= 0) {
            $defaultFeePaise = (int) (($lastVisit?->consultation_fee_paise ?: $lastVisit?->fee_paise) ?? 0);
        }

        return view('clinic.visits.create', [
            'appointment' => $appointment,
            'patient' => $appointment->patient,
            'previous' => Visit::where('patient_id', $appointment->patient_id)->latest('visited_on')->latest('id')->limit(3)->get(),
            'lastFee' => Money::rupees($defaultFeePaise),
            'doctors' => Doctor::with('department')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'clinicServices' => ClinicService::with('department')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Appointment $appointment, ConsultationService $service): RedirectResponse
    {
        $tenantId = app(TenantContext::class)->id();
        $data = $request->validate([
            'complaints' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'prescription' => ['nullable', 'string', 'max:5000'],
            'advice' => ['nullable', 'string', 'max:5000'],
            'follow_up_on' => ['nullable', 'date', 'after:today'],
            'doctor_id' => ['nullable', 'integer', Rule::exists('doctors', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'pay_mode' => ['required', Rule::in(['cash', 'upi', 'unpaid'])],
            'services' => ['nullable', 'array'],
            'services.*.clinic_service_id' => ['nullable', 'integer'],
            'services.*.qty' => ['nullable', 'integer', 'min:1', 'max:99'],
            'custom_service.name' => ['nullable', 'string', 'max:150'],
            'custom_service.price' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'custom_service.qty' => ['nullable', 'integer', 'min:1', 'max:99'],
            'custom_service.gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        $lines = [];
        foreach ($data['services'] ?? [] as $row) {
            if (empty($row['clinic_service_id'])) {
                continue;
            }
            $clinicService = ClinicService::where('is_active', true)->find((int) $row['clinic_service_id']);
            if (! $clinicService) {
                throw ValidationException::withMessages(['services' => __('clinic.rule_bad_service')]);
            }
            $lines[] = [
                'clinic_service_id' => $clinicService->id,
                'name' => $clinicService->name,
                'price_paise' => (int) $clinicService->price_paise,
                'qty' => max(1, (int) ($row['qty'] ?? 1)),
                'gst_rate' => (string) $clinicService->gst_rate,
            ];
        }

        $custom = $data['custom_service'] ?? [];
        if (filled($custom['name'] ?? null)) {
            $lines[] = [
                'name' => trim((string) $custom['name']),
                'price_paise' => Money::toPaise($custom['price'] ?? 0),
                'qty' => max(1, (int) ($custom['qty'] ?? 1)),
                'gst_rate' => (string) ($custom['gst_rate'] ?? '0'),
            ];
        }

        $notes = [
            'complaints' => $data['complaints'] ?? null,
            'diagnosis' => $data['diagnosis'] ?? null,
            'prescription' => $data['prescription'] ?? null,
            'advice' => $data['advice'] ?? null,
            'follow_up_on' => $data['follow_up_on'] ?? null,
        ];

        try {
            $visit = $service->complete(
                $appointment,
                $notes,
                Money::toPaise($data['fee']),
                $data['pay_mode'],
                __('clinic.consultation_fee') . ' — ' . today()->format('d/m/Y'),
                $data['gst_rate'] ?? '0',
                $lines,
                isset($data['doctor_id']) ? (int) $data['doctor_id'] : null,
                isset($data['department_id']) ? (int) $data['department_id'] : null,
            );
        } catch (ClinicRule $e) {
            return back()->withInput()->with('error', __('clinic.rule_' . $e->key));
        } catch (QueryException $e) {
            // Lost the race: another request consulted this appointment first (unique index on visits.appointment_id).
            if ($this->isUniqueViolation($e)) {
                return back()->withInput()->with('error', __('clinic.rule_already_consulted'));
            }
            throw $e;
        }

        return redirect()->route('clinic.visits.show', $visit)->with('status', __('clinic.visit_saved'));
    }

    public function show(Visit $visit): View
    {
        $visit->load('patient.party', 'doctor.department', 'department', 'services');

        return view('clinic.visits.show', ['visit' => $visit]);
    }

    public function edit(Visit $visit): View
    {
        $visit->load('patient.party', 'doctor', 'department');

        return view('clinic.visits.edit', ['visit' => $visit]);
    }

    public function update(Request $request, Visit $visit): RedirectResponse
    {
        if (empty($request->input('follow_up_on')) && filled($request->input('follow_up_date'))) {
            $request->merge(['follow_up_on' => $request->input('follow_up_date')]);
        }

        // Clinical notes only: fee/invoice fields are intentionally not editable here.
        $data = $request->validate([
            'complaints' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'prescription' => ['nullable', 'string', 'max:5000'],
            'advice' => ['nullable', 'string', 'max:5000'],
            'follow_up_on' => ['nullable', 'date', 'after:today'],
        ]);

        $followUp = $data['follow_up_on'] ?? null;
        if ($followUp === null) {
            $followUpStatus = null;
        } elseif ($visit->follow_up_on === null || $visit->follow_up_on->toDateString() !== Carbon::parse($followUp)->toDateString()) {
            $followUpStatus = 'pending';
        } else {
            $followUpStatus = $visit->follow_up_status;
        }

        $visit->update([
            'complaints' => $data['complaints'] ?? null,
            'diagnosis' => $data['diagnosis'] ?? null,
            'prescription' => $data['prescription'] ?? null,
            'advice' => $data['advice'] ?? null,
            'follow_up_on' => $followUp,
            'follow_up_status' => $followUpStatus,
        ]);

        return redirect()->route('clinic.visits.show', $visit)->with('status', __('clinic.visit_updated'));
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        if ($e instanceof UniqueConstraintViolationException) {
            return true;
        }
        $state = (string) ($e->errorInfo[0] ?? '');
        $code = (int) ($e->errorInfo[1] ?? 0);

        return $state === '23000' || $code === 1062 || $code === 19
            || str_contains(strtolower($e->getMessage()), 'unique');
    }
}
