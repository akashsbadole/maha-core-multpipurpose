<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Visit;
use App\Clinic\Services\ClinicRule;
use App\Clinic\Services\ConsultationService;
use App\Clinic\Support\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function create(Appointment $appointment): View|RedirectResponse
    {
        if (! AppointmentStatus::canConsult($appointment->status)) {
            return redirect()->route('clinic.today', ['date' => $appointment->appointment_date->toDateString()])
                ->with('error', __('clinic.rule_appointment_closed'));
        }

        $appointment->load('patient.party');

        return view('clinic.visits.create', [
            'appointment' => $appointment,
            'patient' => $appointment->patient,
            'previous' => Visit::where('patient_id', $appointment->patient_id)->latest('visited_on')->latest('id')->limit(3)->get(),
            'lastFee' => Money::rupees((int) (Visit::where('fee_paise', '>', 0)->latest('id')->value('fee_paise') ?? 0)),
        ]);
    }

    public function store(Request $request, Appointment $appointment, ConsultationService $service): RedirectResponse
    {
        $data = $request->validate([
            'complaints' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'prescription' => ['nullable', 'string', 'max:5000'],
            'advice' => ['nullable', 'string', 'max:5000'],
            'follow_up_on' => ['nullable', 'date', 'after:today'],
            'fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
            'pay_mode' => ['required', Rule::in(['cash', 'upi', 'unpaid'])],
        ]);

        try {
            $visit = $service->complete($appointment, $data, Money::toPaise($data['fee']), $data['pay_mode'], __('clinic.consultation_fee') . ' — ' . today()->format('d/m/Y'), $data['gst_rate'] ?? '0');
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
        $visit->load('patient.party');

        return view('clinic.visits.show', ['visit' => $visit]);
    }

    public function edit(Visit $visit): View
    {
        $visit->load('patient.party');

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
