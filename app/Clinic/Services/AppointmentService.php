<?php

namespace App\Clinic\Services;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Support\AppointmentStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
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

    /**
     * Move an appointment to another date/time. Only booked/arrived appointments with no visit
     * yet can be rescheduled; a date change hands out the next token for the new date (same
     * algorithm and unique-retry as book()), while the same date keeps its token.
     *
     * @throws ClinicRule
     */
    public function reschedule(Appointment $appointment, string $date, ?string $time, ?string $reason): Appointment
    {
        $newDate = Carbon::parse($date)->toDateString();
        $attempts = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($appointment, $newDate, $time, $reason) {
                    $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();

                    if (! AppointmentStatus::canConsult($locked->status)) {
                        throw new ClinicRule('cannot_reschedule');
                    }
                    if (Visit::where('appointment_id', $locked->id)->exists()) {
                        throw new ClinicRule('cannot_reschedule');
                    }

                    $token = $locked->token;
                    if ($locked->appointment_date->toDateString() !== $newDate) {
                        $last = (int) Appointment::whereDate('appointment_date', $newDate)
                            ->whereKeyNot($locked->id)
                            ->orderByDesc('token')->lockForUpdate()->value('token');
                        $token = $last + 1;
                    }

                    $locked->update([
                        'appointment_date' => $newDate,
                        'time' => $time,
                        'token' => $token,
                        'reason' => $reason,
                    ]);

                    return $locked;
                });
            } catch (UniqueConstraintViolationException $e) {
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
