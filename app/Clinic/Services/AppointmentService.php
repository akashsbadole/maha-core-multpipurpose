<?php

namespace App\Clinic\Services;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Support\AppointmentStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    /** Books the patient and hands out the next token number for that date (1, 2, 3 ...). */
    /** @throws ClinicRule */
    public function book(Patient $patient, string $date, ?string $time, ?string $reason, ?int $doctorId = null, ?int $departmentId = null): Appointment
    {
        $attempts = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($patient, $date, $time, $reason, $doctorId, $departmentId) {
                    [$doctorId, $departmentId] = $this->resolveAssignment($doctorId, $departmentId);

                    $last = (int) Appointment::whereDate('appointment_date', $date)
                        ->orderByDesc('token')->lockForUpdate()->value('token');

                    return Appointment::create([
                        'patient_id' => $patient->id,
                        'doctor_id' => $doctorId,
                        'department_id' => $departmentId,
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
     * Optional doctor/department reassignment is passed via $assign keys doctor_id/department_id.
     *
     * @param  array{doctor_id?:?int, department_id?:?int}  $assign
     *
     * @throws ClinicRule
     */
    public function reschedule(Appointment $appointment, string $date, ?string $time, ?string $reason, array $assign = []): Appointment
    {
        $newDate = Carbon::parse($date)->toDateString();
        $attempts = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($appointment, $newDate, $time, $reason, $assign) {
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

                    $update = [
                        'appointment_date' => $newDate,
                        'time' => $time,
                        'token' => $token,
                        'reason' => $reason,
                    ];

                    if (array_key_exists('doctor_id', $assign) || array_key_exists('department_id', $assign)) {
                        [$doctorId, $departmentId] = $this->resolveAssignment(
                            $assign['doctor_id'] ?? null,
                            $assign['department_id'] ?? null,
                        );
                        $update['doctor_id'] = $doctorId;
                        $update['department_id'] = $departmentId;
                    }

                    $locked->update($update);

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

    /**
     * Validate the tenant's active doctor/department and default the department from the doctor when empty.
     *
     * @return array{0:?int, 1:?int}
     *
     * @throws ClinicRule
     */
    private function resolveAssignment(?int $doctorId, ?int $departmentId): array
    {
        $doctor = null;
        if ($doctorId !== null) {
            $doctor = Doctor::where('is_active', true)->find($doctorId);
            if (! $doctor) {
                throw new ClinicRule('bad_doctor');
            }
        }

        if ($departmentId === null && $doctor !== null && $doctor->department_id !== null) {
            $defaultDepartment = Department::where('is_active', true)->find($doctor->department_id);
            if ($defaultDepartment) {
                $departmentId = $defaultDepartment->id;
            }
        }

        if ($departmentId !== null && ! Department::where('is_active', true)->find($departmentId)) {
            throw new ClinicRule('bad_department');
        }

        return [$doctor?->id, $departmentId];
    }
}
