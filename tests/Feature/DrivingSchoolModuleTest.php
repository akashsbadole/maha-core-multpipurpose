<?php

namespace Tests\Feature;

use App\DrivingSchool\Models\Course;
use App\DrivingSchool\Models\Enrollment;
use App\DrivingSchool\Models\Instructor;
use App\DrivingSchool\Models\Lesson;
use App\DrivingSchool\Models\Vehicle;
use App\DrivingSchool\Services\DrivingSchoolService;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Support\InvoiceThemeConfig;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class DrivingSchoolModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Driving School',
            'slug' => 'driving-school',
            'business_type' => 'driving_school',
            'gstin' => '27AAPFU0939F1ZV',
            'address' => 'Nagpur, Maharashtra',
        ]);
        app(TenantContext::class)->set($this->tenant);
    }

    public function test_enrollment_issues_an_interstate_core_invoice_once(): void
    {
        $course = Course::create([
            'name' => 'Car package',
            'included_lessons' => 3,
            'price_paise' => 100000,
            'gst_rate' => '18',
            'sac_code' => '999799',
            'active' => true,
        ]);
        $key = DrivingSchoolService::enrollmentKey();
        $data = [
            'name' => 'Learner',
            'phone' => null,
            'address' => 'Bengaluru, Karnataka',
            'gstin' => null,
            'state_code' => '29',
            'birth_date' => null,
            'course_id' => $course->id,
            'enrolled_on' => '2026-12-01',
            'due_date' => null,
            'place_of_supply_code' => '29',
            'enrollment_key' => $key,
        ];

        $service = app(DrivingSchoolService::class);
        $enrollment = $service->enroll($data);
        $retry = $service->enroll($data);
        $invoice = $enrollment->invoice;

        $this->assertSame($enrollment->id, $retry->id);
        $this->assertSame(1, Invoice::count());
        $this->assertSame('inter_state', $invoice->supply_type);
        $this->assertSame(18000, $invoice->igst_paise);
        $this->assertSame(0, $invoice->cgst_paise);
        $this->assertSame(0, $invoice->sgst_paise);
        $this->assertSame('999799', $invoice->items->first()->hsn_sac_code);
        $this->assertSame('Driving School', $invoice->supplier_name);
        $this->assertSame('27AAPFU0939F1ZV', $invoice->supplier_gstin);
        $this->assertSame('Learner', $invoice->recipient_name);
        $this->assertSame('29', $invoice->place_of_supply_code);
    }

    public function test_enrollment_invoice_uses_driving_school_theme_and_settings_labels(): void
    {
        $owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'phone' => '919000001235',
            'password' => 'secret-pass-1',
        ]);

        $this->actingAs($owner)
            ->put(route('settings.update'), [
                'theme_only' => '1',
                'terms_title' => 'School Terms',
                'terms_body' => 'First rule. Second rule.',
                'signatory_label' => 'Principal',
            ])
            ->assertRedirect(route('settings.edit'));

        $this->tenant->refresh();
        app(TenantContext::class)->set($this->tenant);
        $owner->unsetRelation('tenant');

        $this->assertSame('School Terms', InvoiceThemeConfig::get($this->tenant, 'driving-school', 'terms_title'));
        $this->assertSame('First rule. Second rule.', InvoiceThemeConfig::get($this->tenant, 'driving-school', 'terms_body'));
        $this->assertSame('Principal', InvoiceThemeConfig::get($this->tenant, 'driving-school', 'signatory_label'));

        $course = Course::create([
            'name' => 'Car package',
            'included_lessons' => 3,
            'price_paise' => 100000,
            'gst_rate' => '18',
            'sac_code' => '999799',
            'active' => true,
        ]);
        $data = [
            'name' => 'Learner',
            'phone' => null,
            'address' => 'Bengaluru, Karnataka',
            'gstin' => null,
            'state_code' => '29',
            'birth_date' => null,
            'course_id' => $course->id,
            'enrolled_on' => '2026-12-01',
            'due_date' => null,
            'place_of_supply_code' => '29',
            'enrollment_key' => DrivingSchoolService::enrollmentKey(),
        ];

        $enrollment = app(DrivingSchoolService::class)->enroll($data);
        $invoice = $enrollment->invoice;

        $this->assertSame('driving-school', $invoice->theme);

        $this->actingAs($owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('School Terms')
            ->assertSee('First rule.')
            ->assertSee('Second rule.')
            ->assertSee('Principal');
    }

    public function test_invoice_show_renders_uploaded_logo_and_powered_by_branding(): void
    {
        Storage::fake('public');
        $owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'phone' => '919000001236',
            'password' => 'secret-pass-1',
        ]);
        $course = Course::create([
            'name' => 'Car package',
            'included_lessons' => 3,
            'price_paise' => 100000,
            'gst_rate' => '18',
            'sac_code' => '999799',
            'active' => true,
        ]);
        $invoice = app(DrivingSchoolService::class)->enroll([
            'name' => 'Learner',
            'phone' => null,
            'address' => 'Nagpur, Maharashtra',
            'gstin' => null,
            'state_code' => '27',
            'birth_date' => null,
            'course_id' => $course->id,
            'enrolled_on' => '2026-12-01',
            'due_date' => null,
            'place_of_supply_code' => '27',
            'enrollment_key' => DrivingSchoolService::enrollmentKey(),
        ])->invoice;

        $this->actingAs($owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('viewBox="0 0 64 64"', false)
            ->assertSee('Powered by appixen.com')
            ->assertSee('https://appixen.com', false);

        $path = UploadedFile::fake()->image('school-logo.png', 120, 120)
            ->store('tenant-logos/'.$this->tenant->id, 'public');
        $this->tenant->update(['logo' => $path]);
        $owner->unsetRelation('tenant');
        app(TenantContext::class)->set($this->tenant->fresh());

        $this->actingAs($owner)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('brand-mark-img', false)
            ->assertSee(Storage::url($path), false)
            ->assertSee('Powered by appixen.com');
    }

    public function test_driving_school_pdf_renders_uploaded_logo_and_powered_by_branding(): void
    {
        if (! PdfRenderer::available()) {
            $this->markTestSkipped('mpdf/mpdf is not installed.');
        }

        Storage::fake('public');
        $path = UploadedFile::fake()->image('school-logo.png', 120, 120)
            ->store('tenant-logos/'.$this->tenant->id, 'public');
        $this->tenant->update(['logo' => $path]);
        app(TenantContext::class)->set($this->tenant->fresh());

        $course = Course::create([
            'name' => 'Car package',
            'included_lessons' => 3,
            'price_paise' => 100000,
            'gst_rate' => '18',
            'sac_code' => '999799',
            'active' => true,
        ]);
        $invoice = app(DrivingSchoolService::class)->enroll([
            'name' => 'Learner',
            'phone' => null,
            'address' => 'Nagpur, Maharashtra',
            'gstin' => null,
            'state_code' => '27',
            'birth_date' => null,
            'course_id' => $course->id,
            'enrolled_on' => '2026-12-01',
            'due_date' => null,
            'place_of_supply_code' => '27',
            'enrollment_key' => DrivingSchoolService::enrollmentKey(),
        ])->invoice->loadMissing(['items', 'party', 'creditNotes', 'adjustments']);

        $html = view('invoices.themes.driving-school', [
            'tenant' => $this->tenant->fresh(),
            'invoice' => $invoice,
            'labels' => InvoiceThemeConfig::all($this->tenant, 'driving-school'),
            'amountInWords' => Money::inWords((int) $invoice->total_paise),
            'logoPath' => null,
            'pdf' => true,
        ])->render();

        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString('Powered by appixen.com', $html);
        $this->assertStringNotContainsString('https://appixen.com', $html);

        $pdf = app(PdfDocuments::class)->invoice($invoice, $this->tenant->fresh(), 'en');
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }

    public function test_invoice_create_defaults_to_driving_school_theme(): void
    {
        $owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'phone' => '919000001235',
            'password' => 'secret-pass-1',
        ]);

        $this->actingAs($owner)
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('value="driving-school" selected', false);
    }

    public function test_owner_can_render_driving_school_and_shared_invoice_screens(): void
    {
        $owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'phone' => '919000001235',
            'password' => 'secret-pass-1',
        ]);

        $this->actingAs($owner)
            ->get(route('driving-school.index'))
            ->assertOk();
        $this->actingAs($owner)
            ->get(route('driving-school.students.create'))
            ->assertOk();
        $this->actingAs($owner)
            ->get(route('invoices.create'))
            ->assertOk();
    }

    public function test_attendance_corrections_and_lesson_overlap_rules(): void
    {
        $course = Course::create([
            'name' => 'Manual package',
            'included_lessons' => 3,
            'price_paise' => 100000,
            'gst_rate' => '0',
            'sac_code' => '999799',
            'active' => true,
        ]);
        $enrollment = app(DrivingSchoolService::class)->enroll([
            'name' => 'Learner',
            'phone' => null,
            'address' => null,
            'gstin' => null,
            'state_code' => null,
            'birth_date' => null,
            'course_id' => $course->id,
            'enrolled_on' => '2026-12-01',
            'due_date' => null,
            'place_of_supply_code' => '27',
            'enrollment_key' => DrivingSchoolService::enrollmentKey(),
        ]);
        $instructor = Instructor::create(['name' => 'Instructor']);
        $vehicle = Vehicle::create(['registration_number' => 'MH31AB1234']);
        $service = app(DrivingSchoolService::class);
        $first = $service->scheduleLesson($enrollment, $instructor->id, $vehicle->id, '2026-12-20 10:00:00', 60);

        try {
            $service->scheduleLesson($enrollment, $instructor->id, $vehicle->id, '2026-12-20 10:30:00', 60);
            $this->fail('Overlapping lessons should be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(__('driving_school.lesson_conflict'), $exception->getMessage());
        }

        $service->scheduleLesson($enrollment, $instructor->id, $vehicle->id, '2026-12-20 11:00:00', 60);
        $owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'phone' => '919000001234',
            'password' => 'secret-pass-1',
        ]);
        $service->recordAttendance($first, 'attended', $owner);
        $this->assertSame(2, $enrollment->fresh()->remainingLessons());

        $service->recordAttendance($first->fresh(), 'absent', $owner);
        $this->assertSame(3, $enrollment->fresh()->remainingLessons());
    }

    public function test_expired_packages_cannot_be_scheduled(): void
    {
        $course = Course::create([
            'name' => 'Short validity package',
            'included_lessons' => 3,
            'validity_days' => 1,
            'price_paise' => 100000,
            'gst_rate' => '0',
            'sac_code' => '999799',
            'active' => true,
        ]);
        $enrollment = app(DrivingSchoolService::class)->enroll([
            'name' => 'Learner',
            'phone' => null,
            'address' => null,
            'gstin' => null,
            'state_code' => null,
            'birth_date' => null,
            'course_id' => $course->id,
            'enrolled_on' => '2026-12-01',
            'due_date' => null,
            'place_of_supply_code' => '27',
            'enrollment_key' => DrivingSchoolService::enrollmentKey(),
        ]);
        $instructor = Instructor::create(['name' => 'Instructor']);
        $vehicle = Vehicle::create(['registration_number' => 'MH31AB5678']);

        try {
            app(DrivingSchoolService::class)->scheduleLesson(
                $enrollment,
                $instructor->id,
                $vehicle->id,
                '2026-12-03 10:00:00',
                60
            );
            $this->fail('Expired course packages should not be scheduled.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(__('driving_school.enrollment_expired'), $exception->getMessage());
        }
    }

    public function test_owner_staff_and_viewer_have_differentiated_module_access(): void
    {
        $owner = $this->makeRoleUser('owner', '919000001901');
        $staff = $this->makeRoleUser('staff', '919000001902');
        $viewer = $this->makeRoleUser('viewer', '919000001903');

        $this->assertTrue($owner->hasPermission('driving_school.view'));
        $this->assertTrue($owner->hasPermission('driving_school.operate'));
        $this->assertTrue($owner->hasPermission('driving_school.manage'));
        $this->assertTrue($staff->hasPermission('driving_school.view'));
        $this->assertTrue($staff->hasPermission('driving_school.operate'));
        $this->assertFalse($staff->hasPermission('driving_school.manage'));
        $this->assertTrue($viewer->hasPermission('driving_school.view'));
        $this->assertFalse($viewer->hasPermission('driving_school.operate'));
        $this->assertFalse($viewer->hasPermission('driving_school.manage'));

        $enrollment = $this->makeEnrollment();
        $student = $enrollment->student;
        $course = Course::firstOrFail();
        $instructor = Instructor::create(['name' => 'Instructor']);
        $vehicle = Vehicle::create(['registration_number' => 'MH31AB7788']);
        $lesson = app(DrivingSchoolService::class)->scheduleLesson(
            $enrollment,
            $instructor->id,
            $vehicle->id,
            now()->addDay()->setTime(10, 0)->toDateTimeString(),
            60
        );

        $viewerPages = [
            route('driving-school.index'),
            route('driving-school.lessons.index'),
        ];
        $operatorPages = [
            route('driving-school.students.index'),
            route('driving-school.students.show', $student),
        ];
        $setupPages = [
            route('driving-school.courses.index'),
            route('driving-school.instructors.index'),
            route('driving-school.vehicles.index'),
        ];
        foreach ([$owner, $staff, $viewer] as $user) {
            foreach ($viewerPages as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
        foreach ([$owner, $staff] as $user) {
            foreach ($operatorPages as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
        foreach ($operatorPages as $url) {
            $this->actingAs($viewer)->get($url)->assertForbidden();
        }
        foreach ([$staff, $viewer] as $user) {
            foreach ($setupPages as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
        foreach ($setupPages as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        // Staff and viewer land on the driving-school dashboard, not the billing dashboard.
        foreach ([$staff, $viewer] as $user) {
            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertRedirect(route('driving-school.index'));
        }
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();

        // Viewer: read-only module portal — lessons, attendance and support only.
        $this->actingAs($viewer)
            ->get(route('driving-school.lessons.index'))
            ->assertOk()
            ->assertSee(__('driving_school.attendance'))
            ->assertDontSee('action="' . route('driving-school.lessons.store') . '"', false)
            ->assertDontSee('action="' . route('driving-school.lessons.attendance', $lesson) . '"', false)
            ->assertDontSee('action="' . route('driving-school.lessons.cancel', $lesson) . '"', false)
            ->assertDontSee(route('driving-school.students.show', $student), false);
        $this->actingAs($viewer)
            ->get(route('driving-school.index'))
            ->assertOk()
            ->assertSee(__('driving_school.upcoming_lessons'))
            ->assertSee(__('driving_school.attendance'))
            ->assertSee($student->party->name)
            ->assertSee(route('support.index'), false)
            ->assertDontSee(route('dashboard'), false)
            ->assertDontSee(route('parties.index'), false)
            ->assertDontSee(route('invoices.index'), false)
            ->assertDontSee(route('driving-school.students.index'), false)
            ->assertDontSee(route('driving-school.students.show', $student), false)
            ->assertDontSee(route('driving-school.students.create'), false)
            ->assertDontSee(route('driving-school.courses.index'), false)
            ->assertDontSee(route('driving-school.instructors.index'), false)
            ->assertDontSee(route('driving-school.vehicles.index'), false);
        foreach ([
            route('driving-school.students.create'),
            route('driving-school.courses.create'),
            route('driving-school.courses.edit', $course),
        ] as $url) {
            $this->actingAs($viewer)->get($url)->assertForbidden();
        }

        // Staff: can operate students/lessons/attendance, but not manage setup.
        $this->actingAs($staff)
            ->get(route('driving-school.students.create'))
            ->assertOk();
        $this->actingAs($staff)
            ->get(route('driving-school.lessons.index'))
            ->assertOk()
            ->assertSee('action="' . route('driving-school.lessons.store') . '"', false)
            ->assertSee('action="' . route('driving-school.lessons.attendance', $lesson) . '"', false);
        $this->actingAs($staff)
            ->get(route('driving-school.students.show', $student))
            ->assertOk()
            ->assertSee(route('driving-school.students.license', ['student' => $student, 'kind' => 'learner']), false)
            ->assertSee(route('payments.create', ['party' => $student->party_id, 'invoice_id' => $enrollment->invoice_id]), false);

        // Owner: sees management actions.
        $this->actingAs($owner)
            ->get(route('driving-school.courses.index'))
            ->assertOk()
            ->assertSee(route('driving-school.courses.create'), false)
            ->assertSee(route('driving-school.courses.toggle', $course), false);

        // Viewer cannot mutate anything.
        $viewerPosts = [
            [route('driving-school.students.store'), []],
            [route('driving-school.students.license', ['student' => $student, 'kind' => 'learner']), ['status' => 'completed']],
            [route('driving-school.lessons.store'), []],
            [route('driving-school.lessons.attendance', $lesson), ['status' => 'attended']],
            [route('driving-school.lessons.cancel', $lesson), []],
            [route('driving-school.courses.store'), []],
            [route('driving-school.instructors.store'), []],
            [route('driving-school.vehicles.store'), []],
        ];
        foreach ($viewerPosts as [$url, $payload]) {
            $this->actingAs($viewer)->post($url, $payload)->assertForbidden();
        }
        $this->assertDatabaseMissing('driving_lesson_attendances', ['lesson_id' => $lesson->id]);

        // Staff cannot manage courses, instructors, or vehicles.
        $this->actingAs($staff)->get(route('driving-school.courses.create'))->assertForbidden();
        $this->actingAs($staff)->get(route('driving-school.courses.edit', $course))->assertForbidden();
        $staffSetupWrites = [
            [route('driving-school.courses.store'), []],
            [route('driving-school.courses.toggle', $course), []],
            [route('driving-school.instructors.store'), []],
            [route('driving-school.instructors.toggle', $instructor), []],
            [route('driving-school.vehicles.store'), []],
            [route('driving-school.vehicles.toggle', $vehicle), []],
        ];
        foreach ($staffSetupWrites as [$url, $payload]) {
            $this->actingAs($staff)->post($url, $payload)->assertForbidden();
        }
        // The update route requires PUT/PATCH.
        $this->actingAs($staff)
            ->put(route('driving-school.courses.update', $course), [])
            ->assertForbidden();
    }

    public function test_staff_can_mark_and_correct_attendance_for_own_instructor_lessons(): void
    {
        $staff = $this->makeRoleUser('staff', '919000001912');
        $owner = $this->makeRoleUser('owner', '919000001911');
        $enrollment = $this->makeEnrollment();
        $ownInstructor = Instructor::create(['name' => 'Staff Instructor', 'user_id' => $staff->id]);
        $otherInstructor = Instructor::create(['name' => 'Other Instructor']);
        $vehicle = Vehicle::create(['registration_number' => 'MH31AB7799']);
        $service = app(DrivingSchoolService::class);

        $ownLesson = $service->scheduleLesson($enrollment, $ownInstructor->id, $vehicle->id, '2026-12-20 10:00:00', 60);
        $otherLesson = $service->scheduleLesson($enrollment, $otherInstructor->id, $vehicle->id, '2026-12-20 12:00:00', 60);

        $this->actingAs($staff)
            ->get(route('driving-school.lessons.index'))
            ->assertOk()
            ->assertSee(route('driving-school.lessons.attendance', $ownLesson), false)
            ->assertDontSee(route('driving-school.lessons.attendance', $otherLesson), false);

        $this->actingAs($staff)
            ->post(route('driving-school.lessons.attendance', $ownLesson), ['status' => 'attended'])
            ->assertRedirect()
            ->assertSessionHas('status', __('driving_school.attendance_saved'));

        $this->assertDatabaseHas('driving_lesson_attendances', [
            'lesson_id' => $ownLesson->id,
            'status' => 'attended',
            'marked_by_user_id' => $staff->id,
        ]);
        $this->assertSame('completed', $ownLesson->fresh()->status);
        $this->assertSame(2, $enrollment->fresh()->remainingLessons());

        // Correcting an existing attendance record works from the same screen.
        $this->actingAs($staff)
            ->post(route('driving-school.lessons.attendance', $ownLesson), ['status' => 'absent'])
            ->assertRedirect();
        $this->assertDatabaseHas('driving_lesson_attendances', [
            'lesson_id' => $ownLesson->id,
            'status' => 'absent',
        ]);
        $this->assertSame(3, $enrollment->fresh()->remainingLessons());

        // Staff linked to an instructor cannot mark another instructor's lesson.
        $this->actingAs($staff)
            ->post(route('driving-school.lessons.attendance', $otherLesson), ['status' => 'attended'])
            ->assertForbidden();
        $this->assertDatabaseMissing('driving_lesson_attendances', ['lesson_id' => $otherLesson->id]);

        // Owner has full manage access and can mark any lesson.
        $this->actingAs($owner)
            ->post(route('driving-school.lessons.attendance', $otherLesson), ['status' => 'attended'])
            ->assertRedirect();
        $this->assertDatabaseHas('driving_lesson_attendances', [
            'lesson_id' => $otherLesson->id,
            'status' => 'attended',
            'marked_by_user_id' => $owner->id,
        ]);
        $this->assertSame('completed', $otherLesson->fresh()->status);
    }

    public function test_linked_staff_scheduling_and_cancellation_are_scoped_to_own_instructor(): void
    {
        $staff = $this->makeRoleUser('staff', '919000001922');
        $owner = $this->makeRoleUser('owner', '919000001921');
        $enrollment = $this->makeEnrollment();
        $ownInstructor = Instructor::create(['name' => 'Own Instructor', 'user_id' => $staff->id]);
        $otherInstructor = Instructor::create(['name' => 'Other Instructor']);
        $vehicle = Vehicle::create(['registration_number' => 'MH31AB7801']);
        $service = app(DrivingSchoolService::class);

        $payload = [
            'enrollment_id' => $enrollment->id,
            'instructor_id' => $otherInstructor->id,
            'vehicle_id' => $vehicle->id,
            'starts_at' => '2026-12-21 10:00:00',
            'duration_minutes' => 60,
        ];

        $this->actingAs($staff)->post(route('driving-school.lessons.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('driving_lessons', 0);

        $payload['instructor_id'] = $ownInstructor->id;
        $this->actingAs($staff)->post(route('driving-school.lessons.store'), $payload)->assertRedirect();
        $ownLesson = Lesson::firstOrFail();
        $this->assertSame($ownInstructor->id, $ownLesson->instructor_id);

        $otherLesson = $service->scheduleLesson($enrollment, $otherInstructor->id, $vehicle->id, '2026-12-21 12:00:00', 60);

        $this->actingAs($staff)
            ->get(route('driving-school.lessons.index'))
            ->assertOk()
            ->assertSee('action="' . route('driving-school.lessons.cancel', $ownLesson) . '"', false)
            ->assertDontSee('action="' . route('driving-school.lessons.cancel', $otherLesson) . '"', false);

        $this->actingAs($staff)->post(route('driving-school.lessons.cancel', $otherLesson))->assertForbidden();
        $this->assertSame('scheduled', $otherLesson->fresh()->status);

        $this->actingAs($staff)->post(route('driving-school.lessons.cancel', $ownLesson))->assertRedirect();
        $this->assertSame('cancelled', $ownLesson->fresh()->status);

        $this->actingAs($owner)->post(route('driving-school.lessons.cancel', $otherLesson))->assertRedirect();
        $this->assertSame('cancelled', $otherLesson->fresh()->status);
    }

    private function makeRoleUser(string $role, string $phone): User
    {
        return User::create([
            'tenant_id' => $this->tenant->id,
            'name' => ucfirst($role),
            'phone' => $phone,
            'password' => 'secret-pass-1',
            'role' => $role,
        ]);
    }

    private function makeEnrollment(): Enrollment
    {
        $course = Course::create([
            'name' => 'Practice package',
            'included_lessons' => 3,
            'price_paise' => 100000,
            'gst_rate' => '0',
            'sac_code' => '999799',
            'active' => true,
        ]);

        return app(DrivingSchoolService::class)->enroll([
            'name' => 'Learner',
            'phone' => null,
            'address' => null,
            'gstin' => null,
            'state_code' => null,
            'birth_date' => null,
            'course_id' => $course->id,
            'enrolled_on' => '2026-12-01',
            'due_date' => null,
            'place_of_supply_code' => '27',
            'enrollment_key' => DrivingSchoolService::enrollmentKey(),
        ]);
    }
}
