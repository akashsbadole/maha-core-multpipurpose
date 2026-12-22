<?php

namespace App\Clinic\Services;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\ClinicService;
use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Clinic\Models\Visit;
use App\Clinic\Models\VisitService;
use App\Clinic\Support\AppointmentStatus;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class ConsultationService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    /**
     * Save the consultation, close the appointment, and bill the fee and any selected services:
     * paid by cash/UPI now, or left as a due amount on the patient's ledger. Zero-value bills
     * create no invoice.
     *
     * @param  array{complaints?:?string, diagnosis?:?string, prescription?:?string, advice?:?string, follow_up_on?:?string}  $notes
     * @param  'cash'|'upi'|'unpaid'  $payMode
     * @param  array<int, array{clinic_service_id?:?int, name:string, price_paise:int, qty?:int, gst_rate?:string}>  $services
     *
     * @throws ClinicRule
     */
    public function complete(
        Appointment $appointment,
        array $notes,
        int $feePaise,
        string $payMode,
        string $feeLabel,
        string $gstRate = '0',
        array $services = [],
        ?int $doctorId = null,
        ?int $departmentId = null,
    ): Visit {
        if (! AppointmentStatus::canConsult($appointment->status)) {
            throw new ClinicRule('appointment_closed');
        }
        if (! in_array($payMode, ['cash', 'upi', 'unpaid'], true)) {
            throw new ClinicRule('bad_pay_mode');
        }

        return DB::transaction(function () use ($appointment, $notes, $feePaise, $payMode, $feeLabel, $gstRate, $services, $doctorId, $departmentId) {
            // Re-read the appointment under lock and re-check its status here: the instance handed
            // in may be stale (another receptionist may have consulted/cancelled it meanwhile).
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if (! AppointmentStatus::canConsult($locked->status)) {
                throw new ClinicRule('appointment_closed');
            }
            if (Visit::where('appointment_id', $locked->id)->exists()) {
                throw new ClinicRule('already_consulted');
            }

            $appointment = $locked;
            $appointment->loadMissing('patient.party');
            $party = $appointment->patient->party;
            $today = today()->toDateString();

            $explicitDoctor = $doctorId !== null;
            $explicitDepartment = $departmentId !== null;
            $visitDoctorId = $doctorId ?? $appointment->doctor_id;
            $visitDepartmentId = $departmentId;

            if ($visitDoctorId !== null) {
                $doctorQuery = $explicitDoctor ? Doctor::where('is_active', true) : Doctor::query();
                $doctor = $doctorQuery->find($visitDoctorId);
                if (! $doctor) {
                    throw new ClinicRule('bad_doctor');
                }
                if ($visitDepartmentId === null && $doctor->department_id !== null) {
                    // A freshly selected doctor only defaults to an active department;
                    // an existing appointment keeps whatever it was booked with.
                    if (! $explicitDoctor || Department::where('is_active', true)->find($doctor->department_id)) {
                        $visitDepartmentId = $doctor->department_id;
                    }
                }
            }
            if ($visitDepartmentId === null && ! $explicitDepartment) {
                $visitDepartmentId = $appointment->department_id;
            }
            if ($visitDepartmentId !== null) {
                $departmentQuery = $explicitDepartment ? Department::where('is_active', true) : Department::query();
                if (! $departmentQuery->find($visitDepartmentId)) {
                    throw new ClinicRule('bad_department');
                }
            }

            $invoiceLines = [];
            if ($feePaise > 0) {
                $invoiceLines[] = [
                    'description' => $feeLabel,
                    'qty' => 1,
                    'rate' => Money::rupees($feePaise),
                    'gst_rate' => $gstRate,
                    'hsn_sac_code' => '9999',
                ];
            }

            $normalizedServices = [];
            $servicesPaise = 0;
            foreach ($services as $line) {
                $clinicService = null;
                $clinicServiceId = isset($line['clinic_service_id']) && $line['clinic_service_id'] !== ''
                    ? (int) $line['clinic_service_id']
                    : null;

                if ($clinicServiceId !== null) {
                    $clinicService = ClinicService::where('is_active', true)->find($clinicServiceId);
                    if (! $clinicService) {
                        throw new ClinicRule('bad_service');
                    }
                }

                // Catalogue services always use their stored name/price/GST; only custom lines use posted values.
                $name = $clinicService ? $clinicService->name : trim((string) ($line['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $qty = max(1, (int) ($line['qty'] ?? 1));
                $pricePaise = $clinicService ? (int) $clinicService->price_paise : max(0, (int) ($line['price_paise'] ?? 0));
                $lineGst = $clinicService ? (string) $clinicService->gst_rate : (string) ($line['gst_rate'] ?? '0');
                $lineTotal = $pricePaise * $qty;

                $normalizedServices[] = [
                    'clinic_service_id' => $clinicService?->id,
                    'name' => $name,
                    'price_paise' => $pricePaise,
                    'qty' => $qty,
                    'gst_rate' => $lineGst,
                ];
                $servicesPaise += $lineTotal;

                if ($lineTotal > 0) {
                    $invoiceLines[] = [
                        'description' => $name,
                        'qty' => $qty,
                        'rate' => Money::rupees($pricePaise),
                        'gst_rate' => $lineGst,
                        'hsn_sac_code' => '9999',
                    ];
                }
            }

            $invoiceId = null;
            if ($invoiceLines !== []) {
                $invoice = $this->invoices->create($party, [
                    'issue_date' => $today,
                    'due_date' => $payMode === 'unpaid' ? today()->addDays(7)->toDateString() : null,
                    'lines' => $invoiceLines,
                    'theme' => 'minimal',
                ]);
                $invoiceId = $invoice->id;

                if ($payMode !== 'unpaid') {
                    $due = $invoice->fresh()->duePaise();
                    if ($due > 0) {
                        $this->payments->record($party, $due, ['method' => $payMode, 'paid_on' => $today], $invoice->id);
                    }
                }
            }

            $followUp = $notes['follow_up_on'] ?? null;

            $visit = Visit::create([
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $visitDoctorId,
                'department_id' => $visitDepartmentId,
                'appointment_id' => $appointment->id,
                'visited_on' => $today,
                'complaints' => $notes['complaints'] ?? null,
                'diagnosis' => $notes['diagnosis'] ?? null,
                'prescription' => $notes['prescription'] ?? null,
                'advice' => $notes['advice'] ?? null,
                'follow_up_on' => $followUp,
                'follow_up_status' => $followUp ? 'pending' : null,
                'fee_paise' => $feePaise + $servicesPaise,
                'consultation_fee_paise' => $feePaise,
                'gst_rate' => $gstRate,
                'invoice_id' => $invoiceId,
            ]);

            foreach ($normalizedServices as $line) {
                VisitService::create([
                    'visit_id' => $visit->id,
                    'clinic_service_id' => $line['clinic_service_id'],
                    'name' => $line['name'],
                    'price_paise' => $line['price_paise'],
                    'qty' => $line['qty'],
                    'gst_rate' => $line['gst_rate'],
                ]);
            }

            $appointment->update([
                'doctor_id' => $visitDoctorId,
                'department_id' => $visitDepartmentId,
                'status' => AppointmentStatus::DONE,
            ]);

            return $visit;
        });
    }
}
