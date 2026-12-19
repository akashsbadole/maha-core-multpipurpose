<?php

namespace Tests\Feature;

use App\DrivingSchool\Models\Course;
use App\DrivingSchool\Models\Instructor;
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
}
