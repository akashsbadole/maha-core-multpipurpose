<?php

namespace App\Clinic\Services;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Patient;
use App\Clinic\Support\AppointmentStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    /** Books the patient and hands out the next token number for that date (1, 2, 3 ...). */
    public function book(Patient $patient, string $date, ?string $time, ?string $reason): Appointment
    {
        $attempts = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($patient, $date, $time, $reason) {
                    $last = (int) Appointment::whereDate('appointment_date', $date)
                        ->orderByDesc('token')->lockForUpdate()->value('token');

                    return Appointment::create([
                        'patient_id' => $patient->id,
                        'appointment_date' => $date,
                        'time' => $time,
                        'token' => $last + 1,
                        'status' => AppointmentStatus::BOOKED,
                        'reason' => $reason,
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                // Two receptionists booked at the same instant: the unique index stopped a duplicate token. Retry.
                if (++$attempts >= 3) {
                    throw $e;
                }
            }
        }
    }

    /** @throws ClinicRule */
    public function changeStatus(Appointment $appointment, string $to): Appointment
    {
        if (! AppointmentStatus::canTransition($appointment->status, $to)) {
            throw new ClinicRule('bad_status_change');
        }

        $appointment->update(['status' => $to]);

        return $appointment;
    }
}
