<?php

namespace App\DrivingSchool\Http\Controllers;

use App\DrivingSchool\Models\Course;
use App\DrivingSchool\Models\Enrollment;
use App\DrivingSchool\Models\Instructor;
use App\DrivingSchool\Models\Lesson;
use App\DrivingSchool\Models\LessonAttendance;
use App\DrivingSchool\Models\Student;
use App\DrivingSchool\Models\Vehicle;
use App\DrivingSchool\Services\DrivingSchoolService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Gstin;
use App\Support\IndianStates;
use App\Support\InvoiceCalculator;
use App\Support\Phone;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class DrivingSchoolController extends Controller
{
    public function index(Request $request): View
    {
        $upcomingLessons = Lesson::with(['enrollment.student.party', 'instructor', 'vehicle', 'attendance'])
            ->where('status', Lesson::STATUS_SCHEDULED)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(12)
            ->get();

        $recentAttendance = Lesson::with(['enrollment.student.party', 'instructor', 'attendance.markedBy'])
            ->whereHas('attendance')
            ->orderByDesc('starts_at')
            ->limit(10)
            ->get();

        return view('driving-school.dashboard', [
            'studentCount' => Student::count(),
            'activeCourseCount' => Course::active()->count(),
            'activeInstructorCount' => Instructor::active()->count(),
            'activeVehicleCount' => Vehicle::active()->count(),
            'upcomingLessons' => $upcomingLessons,
            'recentAttendance' => $recentAttendance,
        ]);
    }

    public function courses(): View
    {
        return view('driving-school.courses.index', [
            'courses' => Course::orderBy('name')->paginate(20),
        ]);
    }

    public function createCourse(): View
    {
        return view('driving-school.courses.form', ['course' => null]);
    }

    public function storeCourse(Request $request, DrivingSchoolService $service): RedirectResponse
    {
        $service->createCourse($this->courseData($request));

        return redirect()->route('driving-school.courses.index')->with('status', __('driving_school.course_saved'));
    }

    public function editCourse(Course $course): View
    {
        return view('driving-school.courses.form', ['course' => $course]);
    }

    public function updateCourse(Request $request, Course $course, DrivingSchoolService $service): RedirectResponse
    {
        $service->updateCourse($course, $this->courseData($request));

        return redirect()->route('driving-school.courses.index')->with('status', __('driving_school.course_saved'));
    }

    public function toggleCourse(Course $course): RedirectResponse
    {
        $course->update(['active' => ! $course->active]);

        return back()->with('status', __('driving_school.course_saved'));
    }

    public function students(): View
    {
        return view('driving-school.students.index', [
            'students' => Student::with(['party', 'enrollments.course', 'enrollments.invoice'])
                ->orderByDesc('registered_on')
                ->paginate(25),
        ]);
    }

    public function createStudent(TenantContext $tenants): View
    {
        $tenant = $tenants->get();
        $supplierState = filled($tenant?->gstin) && Gstin::isValid((string) $tenant->gstin)
            ? Gstin::stateCode((string) $tenant->gstin)
            : null;

        return view('driving-school.students.create', [
            'courses' => Course::active()->orderBy('name')->get(),
            'states' => IndianStates::all(),
            'defaultPlaceOfSupply' => $supplierState,
            'enrollmentKey' => DrivingSchoolService::enrollmentKey(),
        ]);
    }

    public function storeStudent(Request $request, DrivingSchoolService $service, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'state_code' => ['nullable', 'string', 'size:2', Rule::in(array_keys(IndianStates::all()))],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'course_id' => ['required', 'integer', Rule::exists('driving_courses', 'id')->where('tenant_id', $tenants->id())],
            'enrolled_on' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date'],
            'place_of_supply_code' => ['nullable', 'string', 'size:2', Rule::in(array_keys(IndianStates::all()))],
            'enrollment_key' => ['required', 'uuid'],
        ]);

        if (filled($data['phone'] ?? null)) {
            $data['phone'] = Phone::normalize($data['phone']);
            if ($data['phone'] === null) {
                throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
            }
        } else {
            $data['phone'] = null;
        }

        $data['gstin'] = Gstin::normalize($data['gstin'] ?? null);
        if ($data['gstin'] !== null && ! Gstin::isValid($data['gstin'])) {
            throw ValidationException::withMessages(['gstin' => __('settings.gstin_invalid')]);
        }
        if ($data['gstin'] !== null && ! IndianStates::contains(Gstin::stateCode($data['gstin']))) {
            throw ValidationException::withMessages(['gstin' => __('settings.gstin_invalid')]);
        }
        if ($data['gstin'] !== null && isset($data['state_code']) && $data['state_code'] !== Gstin::stateCode($data['gstin'])) {
            throw ValidationException::withMessages(['state_code' => __('messages.state_gstin_mismatch')]);
        }

        $data['state_code'] = $data['gstin'] !== null ? Gstin::stateCode($data['gstin']) : ($data['state_code'] ?? null);
        try {
            $enrollment = $service->enroll($data);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('driving-school.students.show', $enrollment->student_id)
            ->with('status', __('driving_school.student_enrolled'));
    }

    public function showStudent(Student $student): View
    {
        $student->load([
            'party',
            'enrollments.course',
            'enrollments.invoice.items',
            'enrollments.lessons.instructor',
            'enrollments.lessons.vehicle',
            'enrollments.lessons.attendance.markedBy',
            'licenseMilestones',
        ]);

        return view('driving-school.students.show', ['student' => $student]);
    }

    public function saveLicense(Request $request, Student $student, string $kind, DrivingSchoolService $service): RedirectResponse
    {
        abort_unless(in_array($kind, ['learner', 'permanent'], true), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['not_started', 'in_progress', 'completed'])],
            'target_on' => ['nullable', 'date'],
            'completed_on' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->updateLicenseMilestone($student, $kind, $data);

        return back()->with('status', __('driving_school.license_saved'));
    }

    public function instructors(TenantContext $tenants): View
    {
        $users = User::where('tenant_id', $tenants->id())
            ->whereIn('role', [User::ROLE_OWNER, User::ROLE_STAFF])
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user) => $user->hasAnyPermission('driving_school.operate', 'driving_school.manage'));

        return view('driving-school.instructors.index', [
            'instructors' => Instructor::with('user')->orderBy('name')->get(),
            'users' => $users,
        ]);
    }

    public function storeInstructor(Request $request, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('tenant_id', $tenants->id()),
                Rule::unique('driving_instructors', 'user_id')->where('tenant_id', $tenants->id()),
            ],
        ]);

        if (filled($data['phone'] ?? null)) {
            $data['phone'] = Phone::normalize($data['phone']);
            if ($data['phone'] === null) {
                throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
            }
        }

        if (! empty($data['user_id'])) {
            $user = User::findOrFail($data['user_id']);
            if (! in_array($user->role, [User::ROLE_OWNER, User::ROLE_STAFF], true)
                || ! $user->hasAnyPermission('driving_school.operate', 'driving_school.manage')) {
                throw ValidationException::withMessages(['user_id' => __('driving_school.instructor_user_invalid')]);
            }
        }

        Instructor::create($data + ['active' => true]);

        return back()->with('status', __('driving_school.instructor_saved'));
    }

    public function toggleInstructor(Instructor $instructor): RedirectResponse
    {
        $instructor->update(['active' => ! $instructor->active]);

        return back()->with('status', __('driving_school.instructor_saved'));
    }

    public function vehicles(): View
    {
        return view('driving-school.vehicles.index', [
            'vehicles' => Vehicle::orderBy('registration_number')->get(),
        ]);
    }

    public function storeVehicle(Request $request, TenantContext $tenants): RedirectResponse
    {
        $request->merge(['registration_number' => mb_strtoupper(trim((string) $request->input('registration_number')))]);
        $data = $request->validate([
            'registration_number' => ['required', 'string', 'max:20', Rule::unique('driving_vehicles', 'registration_number')->where('tenant_id', $tenants->id())],
            'description' => ['nullable', 'string', 'max:120'],
        ]);
        Vehicle::create($data + ['active' => true]);

        return back()->with('status', __('driving_school.vehicle_saved'));
    }

    public function toggleVehicle(Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update(['active' => ! $vehicle->active]);

        return back()->with('status', __('driving_school.vehicle_saved'));
    }

    public function lessons(Request $request, DrivingSchoolService $service): View
    {
        $enrollments = Enrollment::with(['student.party', 'course'])
            ->where('status', 'active')
            ->orderByDesc('enrolled_on')
            ->get()
            ->filter(fn (Enrollment $enrollment) => $enrollment->remainingLessons() > 0);

        $lessons = Lesson::with(['enrollment.student.party', 'instructor', 'vehicle', 'attendance.markedBy'])
            ->orderByDesc('starts_at')
            ->limit(50)
            ->get();

        $user = $request->user();
        $instructors = Instructor::active()->orderBy('name')->get();

        if (! $user->hasPermission('driving_school.manage')) {
            $linked = Instructor::where('user_id', $user->id)->first();
            if ($linked !== null) {
                $instructors = $instructors->where('id', $linked->id)->values();
            }
        }

        return view('driving-school.lessons.index', [
            'enrollments' => $enrollments,
            'instructors' => $instructors,
            'vehicles' => Vehicle::active()->orderBy('registration_number')->get(),
            'lessons' => $lessons,
            'attendanceStatuses' => LessonAttendance::STATUSES,
            'canOperate' => $user->hasAnyPermission('driving_school.operate', 'driving_school.manage'),
            'canMarkAttendance' => $lessons->mapWithKeys(
                fn (Lesson $lesson) => [$lesson->id => $service->canRecordAttendance($user, $lesson)]
            ),
            'canCancelLesson' => $lessons->mapWithKeys(
                fn (Lesson $lesson) => [
                    $lesson->id => $lesson->status === Lesson::STATUS_SCHEDULED
                        && ! $lesson->attendance
                        && $service->canOperateLesson($user, $lesson),
                ]
            ),
        ]);
    }

    public function storeLesson(Request $request, DrivingSchoolService $service, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'integer', Rule::exists('driving_enrollments', 'id')->where('tenant_id', $tenants->id())],
            'instructor_id' => ['required', 'integer', Rule::exists('driving_instructors', 'id')->where('tenant_id', $tenants->id())],
            'vehicle_id' => ['required', 'integer', Rule::exists('driving_vehicles', 'id')->where('tenant_id', $tenants->id())],
            'starts_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'between:15,240'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $service->canScheduleForInstructor($request->user(), (int) $data['instructor_id'])) {
            throw new AuthorizationException();
        }

        try {
            $service->scheduleLesson(
                Enrollment::findOrFail($data['enrollment_id']),
                (int) $data['instructor_id'],
                (int) $data['vehicle_id'],
                $data['starts_at'],
                (int) $data['duration_minutes'],
                $data['notes'] ?? null
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('status', __('driving_school.lesson_scheduled'));
    }

    public function markAttendance(Request $request, Lesson $lesson, DrivingSchoolService $service): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(LessonAttendance::STATUSES)]]);
        try {
            $service->recordAttendance($lesson, $data['status'], $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', __('driving_school.attendance_saved'));
    }

    public function cancelLesson(Request $request, Lesson $lesson, DrivingSchoolService $service): RedirectResponse
    {
        try {
            $service->cancelLesson($lesson, $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', __('driving_school.lesson_cancelled'));
    }

    /** @return array<string, mixed> */
    private function courseData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'included_lessons' => ['required', 'integer', 'between:1,1000'],
            'validity_days' => ['nullable', 'integer', 'between:0,3650'],
            'price' => ['required', 'numeric', 'between:0,100000000'],
            'gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'sac_code' => ['required', 'string', 'regex:/^\d{4}(?:\d{2}){0,2}$/'],
        ]);
    }
}
