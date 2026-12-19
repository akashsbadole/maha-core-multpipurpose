<?php

namespace App\Clinic\Services;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Visit;
use App\Clinic\Support\AppointmentStatus;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;

class ConsultationService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    /**
     * Save the consultation, close the appointment, and bill the fee: paid by cash/UPI now, or left
     * as a due amount on the patient's ledger. A zero fee creates no invoice.
     *
     * @param  array{complaints?:?string, diagnosis?:?string, prescription?:?string, advice?:?string, follow_up_on?:?string}  $notes
     * @param  'cash'|'upi'|'unpaid'  $payMode
     *
     * @throws ClinicRule
     */
    public function complete(Appointment $appointment, array $notes, int $feePaise, string $payMode, string $feeLabel, string $gstRate = '0'): Visit
    {
        if (! AppointmentStatus::canConsult($appointment->status)) {
            throw new ClinicRule('appointment_closed');
        }
        if (! in_array($payMode, ['cash', 'upi', 'unpaid'], true)) {
            throw new ClinicRule('bad_pay_mode');
        }

        return DB::transaction(function () use ($appointment, $notes, $feePaise, $payMode, $feeLabel, $gstRate) {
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

            $invoiceId = null;
            if ($feePaise > 0) {
                $invoice = $this->invoices->create($party, [
                    'issue_date' => $today,
                    'due_date' => $payMode === 'unpaid' ? today()->addDays(7)->toDateString() : null,
                    'lines' => [['description' => $feeLabel, 'qty' => 1, 'rate' => \App\Support\Money::rupees($feePaise), 'gst_rate' => $gstRate, 'hsn_sac_code' => '9999']],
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
                'appointment_id' => $appointment->id,
                'visited_on' => $today,
                'complaints' => $notes['complaints'] ?? null,
                'diagnosis' => $notes['diagnosis'] ?? null,
                'prescription' => $notes['prescription'] ?? null,
                'advice' => $notes['advice'] ?? null,
                'follow_up_on' => $followUp,
                'follow_up_status' => $followUp ? 'pending' : null,
                'fee_paise' => $feePaise,
                'gst_rate' => $gstRate,
                'invoice_id' => $invoiceId,
            ]);

            $appointment->update(['status' => AppointmentStatus::DONE]);

            return $visit;
        });
    }
}
