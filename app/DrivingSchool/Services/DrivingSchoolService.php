<?php

namespace App\DrivingSchool\Services;

use App\DrivingSchool\Models\Course;
use App\DrivingSchool\Models\Enrollment;
use App\DrivingSchool\Models\Instructor;
use App\DrivingSchool\Models\Lesson;
use App\DrivingSchool\Models\LessonAttendance;
use App\DrivingSchool\Models\LicenseMilestone;
use App\DrivingSchool\Models\Student;
use App\DrivingSchool\Models\Vehicle;
use App\Models\Party;
use App\Models\User;
use App\Services\InvoiceService;
use App\Support\Gstin;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DrivingSchoolService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly TenantContext $tenants,
    ) {
    }

    /**
     * @param  array{name:string, phone:?string, address:?string, gstin:?string, state_code:?string, birth_date:?string, course_id:int, enrolled_on:string, due_date:?string, place_of_supply_code:?string, enrollment_key:string}  $data
     */
    public function enroll(array $data): Enrollment
    {
        try {
            return DB::transaction(function () use ($data) {
                $existing = Enrollment::where('enrollment_key', $data['enrollment_key'])->first();
                if ($existing !== null) {
                    return $existing->load(['student.party', 'course', 'invoice']);
                }

                $course = Course::whereKey($data['course_id'])->lockForUpdate()->firstOrFail();
                if (! $course->active) {
                    throw new InvalidArgumentException(__('driving_school.course_inactive'));
                }

                $party = Party::create([
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'gstin' => $data['gstin'],
                    'state_code' => $data['gstin'] ? Gstin::stateCode($data['gstin']) : $data['state_code'],
                    'birth_date' => $data['birth_date'],
                ]);
                $student = Student::create([
                    'party_id' => $party->id,
                    'registered_on' => $data['enrolled_on'],
                ]);

                $enrolledOn = CarbonImmutable::parse($data['enrolled_on']);
                $endsOn = $course->validity_days > 0
                    ? $enrolledOn->addDays($course->validity_days)->toDateString()
                    : null;
                $invoice = $this->invoices->create($party, [
                    'issue_date' => today()->toDateString(),
                    'due_date' => $data['due_date'] ?: null,
                    'place_of_supply_code' => $data['place_of_supply_code'] ?: $party->state_code,
                    'notes' => __('driving_school.package_invoice_note', ['course' => $course->name]),
                    'theme' => 'driving-school',
                    'lines' => [[
                        'description' => $course->name,
                        'hsn_sac_code' => $course->sac_code,
                        'qty' => 1,
                        'rate' => Money::rupees((int) $course->price_paise),
                        'gst_rate' => number_format((float) $course->gst_rate, 2, '.', ''),
                    ]],
                ]);

                $enrollment = Enrollment::create([
                    'student_id' => $student->id,
                    'course_id' => $course->id,
                    'invoice_id' => $invoice->id,
                    'enrollment_key' => $data['enrollment_key'],
                    'enrolled_on' => $enrolledOn->toDateString(),
                    'ends_on' => $endsOn,
                    'included_lessons' => $course->included_lessons,
                    'status' => 'active',
                ]);

                return $enrollment->load(['student.party', 'course', 'invoice']);
            });
        } catch (QueryException $exception) {
            $existing = Enrollment::where('enrollment_key', $data['enrollment_key'])->first();
            if ($existing !== null) {
                return $existing->load(['student.party', 'course', 'invoice']);
            }

            throw $exception;
        }
    }

    public function createCourse(array $data): Course
    {
        return Course::create([
            'name' => trim($data['name']),
            'included_lessons' => (int) $data['included_lessons'],
            'validity_days' => (int) ($data['validity_days'] ?? 0),
            'price_paise' => Money::toPaise($data['price']),
            'gst_rate' => $data['gst_rate'],
            'sac_code' => $data['sac_code'],
            'active' => true,
        ]);
    }

    public function updateCourse(Course $course, array $data): Course
    {
        $course->update([
            'name' => trim($data['name']),
            'included_lessons' => (int) $data['included_lessons'],
            'validity_days' => (int) ($data['validity_days'] ?? 0),
            'price_paise' => Money::toPaise($data['price']),
            'gst_rate' => $data['gst_rate'],
            'sac_code' => $data['sac_code'],
        ]);

        return $course->refresh();
    }

    public function scheduleLesson(Enrollment $enrollment, int $instructorId, int $vehicleId, string $startsAt, int $durationMinutes, ?string $notes = null): Lesson
    {
        $start = CarbonImmutable::parse($startsAt);
        $end = $start->addMinutes($durationMinutes);

        return DB::transaction(function () use ($enrollment, $instructorId, $vehicleId, $start, $end, $notes) {
            $lockedEnrollment = Enrollment::whereKey($enrollment->getKey())->lockForUpdate()->firstOrFail();
            if ($lockedEnrollment->ends_on !== null && $lockedEnrollment->ends_on->lt($start->toDateString())) {
                throw new InvalidArgumentException(__('driving_school.enrollment_expired'));
            }
            if ($lockedEnrollment->status !== 'active' || $lockedEnrollment->remainingLessons() < 1) {
                throw new InvalidArgumentException(__('driving_school.no_lessons_remaining'));
            }
            Student::whereKey($lockedEnrollment->student_id)->lockForUpdate()->firstOrFail();
            $instructor = Instructor::whereKey($instructorId)->lockForUpdate()->firstOrFail();
            $vehicle = Vehicle::whereKey($vehicleId)->lockForUpdate()->firstOrFail();
            if (! $instructor->active || ! $vehicle->active) {
                throw new InvalidArgumentException(__('driving_school.resource_inactive'));
            }

            $conflict = Lesson::where('status', '!=', Lesson::STATUS_CANCELLED)
                ->where('starts_at', '<', $end->toDateTimeString())
                ->where('ends_at', '>', $start->toDateTimeString())
                ->where(function ($query) use ($instructorId, $vehicleId, $lockedEnrollment) {
                    $query->where('instructor_id', $instructorId)
                        ->orWhere('vehicle_id', $vehicleId)
                        ->orWhereHas('enrollment', fn ($enrollments) => $enrollments->where('student_id', $lockedEnrollment->student_id));
                })
                ->lockForUpdate()
                ->exists();
            if ($conflict) {
                throw new InvalidArgumentException(__('driving_school.lesson_conflict'));
            }

            return Lesson::create([
                'enrollment_id' => $lockedEnrollment->id,
                'instructor_id' => $instructor->id,
                'vehicle_id' => $vehicle->id,
                'starts_at' => $start->toDateTimeString(),
                'ends_at' => $end->toDateTimeString(),
                'status' => Lesson::STATUS_SCHEDULED,
                'notes' => $notes,
            ]);
        });
    }

    public function canOperateLesson(User $user, Lesson $lesson): bool
    {
        if (! $user->hasAnyPermission('driving_school.operate', 'driving_school.manage')) {
            return false;
        }

        if ($user->hasPermission('driving_school.manage')) {
            return true;
        }

        $instructor = Instructor::where('user_id', $user->id)->first();

        return $instructor === null || (int) $lesson->instructor_id === (int) $instructor->id;
    }

    public function canScheduleForInstructor(User $user, int $instructorId): bool
    {
        if (! $user->hasAnyPermission('driving_school.operate', 'driving_school.manage')) {
            return false;
        }

        if ($user->hasPermission('driving_school.manage')) {
            return true;
        }

        $instructor = Instructor::where('user_id', $user->id)->first();

        return $instructor === null || (int) $instructor->id === $instructorId;
    }

    public function canRecordAttendance(User $user, Lesson $lesson): bool
    {
        return $lesson->status !== Lesson::STATUS_CANCELLED
            && $this->canOperateLesson($user, $lesson);
    }

    public function recordAttendance(Lesson $lesson, string $status, User $user): LessonAttendance
    {
        if (! $user->hasAnyPermission('driving_school.operate', 'driving_school.manage')) {
            throw new AuthorizationException();
        }
        if (! in_array($status, LessonAttendance::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown attendance status.');
        }

        return DB::transaction(function () use ($lesson, $status, $user) {
            $locked = Lesson::whereKey($lesson->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status === Lesson::STATUS_CANCELLED) {
                throw new InvalidArgumentException(__('driving_school.cancelled_lesson_attendance'));
            }
            if (! $this->canRecordAttendance($user, $locked)) {
                throw new AuthorizationException();
            }

            $attendance = LessonAttendance::updateOrCreate(
                ['lesson_id' => $locked->id],
                ['status' => $status, 'marked_by_user_id' => $user->id, 'marked_at' => now()]
            );
            $locked->update(['status' => Lesson::STATUS_COMPLETED]);

            return $attendance;
        });
    }

    public function cancelLesson(Lesson $lesson, User $user): Lesson
    {
        if (! $this->canOperateLesson($user, $lesson)) {
            throw new AuthorizationException();
        }

        return DB::transaction(function () use ($lesson) {
            $locked = Lesson::whereKey($lesson->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== Lesson::STATUS_SCHEDULED || $locked->attendance()->exists()) {
                throw new InvalidArgumentException(__('driving_school.lesson_cannot_cancel'));
            }

            $locked->update(['status' => Lesson::STATUS_CANCELLED]);

            return $locked->refresh();
        });
    }

    public function updateLicenseMilestone(Student $student, string $kind, array $data): LicenseMilestone
    {
        $completedOn = $data['status'] === 'completed'
            ? ($data['completed_on'] ?? today()->toDateString())
            : null;

        return LicenseMilestone::updateOrCreate(
            ['student_id' => $student->id, 'kind' => $kind],
            [
                'status' => $data['status'],
                'target_on' => $data['target_on'] ?? null,
                'completed_on' => $completedOn,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]
        );
    }

    public static function enrollmentKey(): string
    {
        return (string) Str::uuid();
    }
}
