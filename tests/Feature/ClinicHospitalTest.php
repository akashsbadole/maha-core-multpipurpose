<?php

namespace Tests\Feature;

use App\Catalogue\Models\Entry;
use App\Clinic\Models\Appointment;
use App\Clinic\Models\ClinicService;
use App\Clinic\Models\Department;
use App\Clinic\Models\Doctor;
use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Models\VisitService;
use App\Clinic\Services\AppointmentService;
use App\Clinic\Services\ClinicRule;
use App\Clinic\Services\ConsultationService;
use App\Clinic\Services\PatientService;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LedgerService;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClinicHospitalTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'en']);
        app()->setLocale('en');
    }

    private function makeTenant(string $name = 'City Hospital', string $type = 'clinic', array $overrides = []): Tenant
    {
        $this->seq++;

        return Tenant::create(array_merge([
            'name' => $name,
            'slug' => 'hospital-' . $this->seq . '-' . substr(md5($name), 0, 6),
            'business_type' => $type,
            'catalog_published' => true,
        ], $overrides));
    }

    private function makeUser(Tenant $tenant, string $role = 'owner'): User
    {
        $this->seq++;

        return User::create([
            'tenant_id' => $tenant->id,
            'name' => $tenant->name . ' ' . $role,
            'phone' => sprintf('9198767%05d', $this->seq),
            'password' => 'secret-pass-1',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    /** @return array{0:Tenant,1:User} */
    private function clinicShop(): array
    {
        $tenant = $this->makeTenant();
        app(TenantContext::class)->set($tenant);
        $user = $this->makeUser($tenant);
        $this->actingAs($user);

        return [$tenant, $user];
    }

    private function makePatient(string $name = 'Suresh Patil', string $phone = '9822012345'): Patient
    {
        return app(PatientService::class)->create($name, $phone, 40, 'male');
    }

    private function makeDepartment(string $name = 'Cardiology', array $overrides = []): Department
    {
        return Department::create(array_merge([
            'name' => $name,
            'description' => $name . ' department',
            'is_active' => true,
            'sort_order' => 0,
        ], $overrides));
    }

    private function makeDoctor(?Department $department = null, string $name = 'Dr. Kavita Rao', array $overrides = []): Doctor
    {
        return Doctor::create(array_merge([
            'department_id' => $department?->id,
            'name' => $name,
            'specialization' => 'Cardiologist',
            'consultation_fee_paise' => 50000,
            'is_active' => true,
            'sort_order' => 0,
        ], $overrides));
    }

    private function makeService(?Department $department = null, string $name = 'ECG', array $overrides = []): ClinicService
    {
        return ClinicService::create(array_merge([
            'department_id' => $department?->id,
            'name' => $name,
            'price_paise' => 15000,
            'gst_rate' => '5',
            'is_active' => true,
            'sort_order' => 0,
        ], $overrides));
    }

    public function test_department_crud_validation_and_delete_guard(): void
    {
        $this->clinicShop();

        $this->post(route('clinic.departments.store'), [
            'name' => '  Orthopaedics  ',
            'description' => ' Bone care ',
            'sort_order' => '2',
            'is_active' => '1',
        ])->assertRedirect(route('clinic.departments.index'));

        $department = Department::sole();
        $this->assertSame('Orthopaedics', $department->name);
        $this->assertSame('Bone care', $department->description);
        $this->assertSame(2, $department->sort_order);
        $this->assertTrue($department->is_active);

        $this->get(route('clinic.departments.index'))->assertOk()->assertSee('Orthopaedics');
        $this->get(route('clinic.departments.edit', $department))->assertOk()->assertSee('Orthopaedics');

        $this->put(route('clinic.departments.update', $department), [
            'name' => 'Ortho Unit',
            'description' => '',
            'sort_order' => '5',
            'is_active' => '0',
        ])->assertRedirect(route('clinic.departments.index'));

        $department->refresh();
        $this->assertSame('Ortho Unit', $department->name);
        $this->assertNull($department->description);
        $this->assertSame(5, $department->sort_order);
        $this->assertFalse($department->is_active);

        $this->post(route('clinic.departments.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
        $this->assertSame(1, Department::count());

        // Blocked when a doctor references the department.
        $this->makeDoctor($department);
        $this->from(route('clinic.departments.index'))
            ->delete(route('clinic.departments.destroy', $department))
            ->assertRedirect(route('clinic.departments.index'))
            ->assertSessionHas('error');
        $this->assertModelExists($department);

        // Blocked when a service references the department.
        $withService = $this->makeDepartment('ENT');
        $this->makeService($withService, 'Hearing test');
        $this->from(route('clinic.departments.index'))
            ->delete(route('clinic.departments.destroy', $withService))
            ->assertSessionHas('error');
        $this->assertModelExists($withService);

        // Blocked when an appointment references the department.
        $withAppointment = $this->makeDepartment('Paediatrics');
        app(AppointmentService::class)->book(
            $this->makePatient(),
            today()->toDateString(),
            null,
            null,
            null,
            $withAppointment->id,
        );
        $this->from(route('clinic.departments.index'))
            ->delete(route('clinic.departments.destroy', $withAppointment))
            ->assertSessionHas('error');
        $this->assertModelExists($withAppointment);

        // An unused department can be deleted.
        $unused = $this->makeDepartment('Dermatology');
        $this->delete(route('clinic.departments.destroy', $unused))
            ->assertRedirect(route('clinic.departments.index'))
            ->assertSessionHas('status');
        $this->assertModelMissing($unused);
    }

    public function test_service_crud_delete_guard_and_gst_validation(): void
    {
        $this->clinicShop();
        $department = $this->makeDepartment('Diagnostics');

        $this->post(route('clinic.services.store'), [
            'name' => 'Blood Sugar',
            'department_id' => $department->id,
            'description' => 'Fasting test',
            'price' => '250.50',
            'gst_rate' => '12',
            'sort_order' => '3',
            'is_active' => '1',
        ])->assertRedirect(route('clinic.services.index'));

        $service = ClinicService::sole();
        $this->assertSame('Blood Sugar', $service->name);
        $this->assertSame($department->id, $service->department_id);
        $this->assertSame(25050, $service->price_paise);
        $this->assertSame('12.00', (string) $service->gst_rate);
        $this->assertTrue($service->is_active);

        $this->get(route('clinic.services.index'))->assertOk()->assertSee('Blood Sugar');
        $this->get(route('clinic.services.edit', $service))->assertOk()->assertSee('Blood Sugar');

        $this->post(route('clinic.services.store'), [
            'name' => 'Bad GST',
            'price' => '100',
            'gst_rate' => '7',
        ])->assertSessionHasErrors('gst_rate');
        $this->assertSame(1, ClinicService::count());

        $this->put(route('clinic.services.update', $service), [
            'name' => 'Fasting Sugar',
            'department_id' => '',
            'price' => '300',
            'gst_rate' => '5',
            'sort_order' => '4',
            'is_active' => '1',
        ])->assertRedirect(route('clinic.services.index'));

        $service->refresh();
        $this->assertSame('Fasting Sugar', $service->name);
        $this->assertNull($service->department_id);
        $this->assertSame(30000, $service->price_paise);
        $this->assertSame('5.00', (string) $service->gst_rate);

        // Blocked once used in a visit.
        $visit = Visit::create([
            'patient_id' => $this->makePatient()->id,
            'visited_on' => today()->toDateString(),
            'fee_paise' => 0,
        ]);
        VisitService::create([
            'visit_id' => $visit->id,
            'clinic_service_id' => $service->id,
            'name' => $service->name,
            'price_paise' => $service->price_paise,
            'qty' => 1,
            'gst_rate' => $service->gst_rate,
        ]);

        $this->from(route('clinic.services.index'))
            ->delete(route('clinic.services.destroy', $service))
            ->assertRedirect(route('clinic.services.index'))
            ->assertSessionHas('error');
        $this->assertModelExists($service);

        $unused = $this->makeService(null, 'Dressing');
        $this->delete(route('clinic.services.destroy', $unused))
            ->assertRedirect(route('clinic.services.index'))
            ->assertSessionHas('status');
        $this->assertModelMissing($unused);
    }

    public function test_doctor_crud_photo_lifecycle_and_delete_guard(): void
    {
        Storage::fake('local');
        [$tenant] = $this->clinicShop();
        $department = $this->makeDepartment('Cardiology');

        $this->post(route('clinic.doctors.store'), [
            'name' => 'Dr. Kavita Rao',
            'department_id' => $department->id,
            'specialization' => 'Cardiologist',
            'qualification' => 'MD, DM',
            'registration_no' => 'MCI-12345',
            'phone' => '9822011111',
            'email' => 'kavita@example.com',
            'experience_years' => '12',
            'consultation_fee' => '450.50',
            'bio' => 'Senior cardiologist',
            'availability' => 'Mon-Sat 10am-2pm',
            'photo' => UploadedFile::fake()->image('doctor.jpg'),
            'sort_order' => '2',
            'is_active' => '1',
        ])->assertRedirect(route('clinic.doctors.index'));

        $doctor = Doctor::sole();
        $this->assertSame('Dr. Kavita Rao', $doctor->name);
        $this->assertSame($department->id, $doctor->department_id);
        $this->assertSame('MCI-12345', $doctor->registration_no);
        $this->assertSame(12, $doctor->experience_years);
        $this->assertSame(45050, $doctor->consultation_fee_paise);
        $this->assertTrue($doctor->is_active);
        $this->assertStringStartsWith('clinic/doctors/' . $tenant->id . '/', $doctor->photo_path);
        Storage::disk('local')->assertExists($doctor->photo_path);
        $firstPhoto = $doctor->photo_path;

        $this->get(route('clinic.doctors.index'))->assertOk()->assertSee('Dr. Kavita Rao');
        $this->get(route('clinic.doctors.edit', $doctor))->assertOk()->assertSee('Dr. Kavita Rao');

        // Update without a photo keeps the current file.
        $this->put(route('clinic.doctors.update', $doctor), [
            'name' => 'Dr. Kavita Rao-Deshmukh',
            'department_id' => $department->id,
            'consultation_fee' => '500',
            'is_active' => '1',
        ])->assertRedirect(route('clinic.doctors.index'));
        $doctor->refresh();
        $this->assertSame('Dr. Kavita Rao-Deshmukh', $doctor->name);
        $this->assertSame(50000, $doctor->consultation_fee_paise);
        $this->assertSame($firstPhoto, $doctor->photo_path);
        Storage::disk('local')->assertExists($firstPhoto);

        // Replacing the photo deletes the previous file.
        $this->put(route('clinic.doctors.update', $doctor), [
            'name' => $doctor->name,
            'department_id' => $department->id,
            'consultation_fee' => '500',
            'photo' => UploadedFile::fake()->image('doctor-new.jpg'),
            'is_active' => '1',
        ])->assertRedirect(route('clinic.doctors.index'));
        $doctor->refresh();
        $secondPhoto = $doctor->photo_path;
        $this->assertNotSame($firstPhoto, $secondPhoto);
        Storage::disk('local')->assertMissing($firstPhoto);
        Storage::disk('local')->assertExists($secondPhoto);

        // Removing the photo clears the column and deletes the file.
        $this->put(route('clinic.doctors.update', $doctor), [
            'name' => $doctor->name,
            'department_id' => $department->id,
            'consultation_fee' => '500',
            'remove_photo' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('clinic.doctors.index'));
        $doctor->refresh();
        $this->assertNull($doctor->photo_path);
        Storage::disk('local')->assertMissing($secondPhoto);

        // A department from another tenant is rejected.
        $other = $this->makeTenant('Other Hospital');
        app(TenantContext::class)->set($other);
        $otherDepartment = $this->makeDepartment('Other Dept');
        app(TenantContext::class)->set($tenant);

        $this->post(route('clinic.doctors.store'), [
            'name' => 'Cross Tenant Doctor',
            'department_id' => $otherDepartment->id,
            'consultation_fee' => '100',
            'is_active' => '1',
        ])->assertSessionHasErrors('department_id');
        $this->assertSame(1, Doctor::count());

        // Blocked when an appointment references the doctor.
        app(AppointmentService::class)->book(
            $this->makePatient(),
            today()->toDateString(),
            null,
            null,
            $doctor->id,
            $department->id,
        );
        $this->from(route('clinic.doctors.index'))
            ->delete(route('clinic.doctors.destroy', $doctor))
            ->assertRedirect(route('clinic.doctors.index'))
            ->assertSessionHas('error');
        $this->assertModelExists($doctor);

        // Unreferenced doctor deletes row and photo.
        $this->post(route('clinic.doctors.store'), [
            'name' => 'Dr. Temporary',
            'department_id' => $department->id,
            'consultation_fee' => '100',
            'photo' => UploadedFile::fake()->image('temp.jpg'),
            'is_active' => '1',
        ])->assertRedirect(route('clinic.doctors.index'));
        $temporary = Doctor::where('name', 'Dr. Temporary')->sole();
        $temporaryPhoto = $temporary->photo_path;
        Storage::disk('local')->assertExists($temporaryPhoto);

        $this->delete(route('clinic.doctors.destroy', $temporary))
            ->assertRedirect(route('clinic.doctors.index'))
            ->assertSessionHas('status');
        $this->assertModelMissing($temporary);
        Storage::disk('local')->assertMissing($temporaryPhoto);
    }

    public function test_cross_tenant_department_doctor_and_service_routes_404(): void
    {
        [$tenantA] = $this->clinicShop();
        $departmentA = $this->makeDepartment('Cardiology A');
        $doctorA = $this->makeDoctor($departmentA, 'Dr. Alpha');
        $serviceA = $this->makeService($departmentA, 'Alpha Scan');

        $tenantB = $this->makeTenant('Other Hospital B');
        $userB = $this->makeUser($tenantB);
        app(TenantContext::class)->set($tenantB);
        $this->actingAs($userB);

        $checks = [
            ['get', route('clinic.departments.edit', $departmentA)],
            ['put', route('clinic.departments.update', $departmentA)],
            ['delete', route('clinic.departments.destroy', $departmentA)],
            ['get', route('clinic.doctors.edit', $doctorA)],
            ['put', route('clinic.doctors.update', $doctorA)],
            ['delete', route('clinic.doctors.destroy', $doctorA)],
            ['get', route('clinic.services.edit', $serviceA)],
            ['put', route('clinic.services.update', $serviceA)],
            ['delete', route('clinic.services.destroy', $serviceA)],
        ];

        foreach ($checks as [$method, $url]) {
            $this->{$method}($url, ['name' => 'Tampered', 'price' => '100'])->assertNotFound();
        }

        app(TenantContext::class)->set($tenantA);
        $this->assertSame('Cardiology A', $departmentA->fresh()->name);
        $this->assertSame('Dr. Alpha', $doctorA->fresh()->name);
        $this->assertSame('Alpha Scan', $serviceA->fresh()->name);
    }

    public function test_booking_and_reschedule_with_doctor_and_department(): void
    {
        $this->clinicShop();
        $cardiology = $this->makeDepartment('Cardiology');
        $neurology = $this->makeDepartment('Neurology');
        $doctorA = $this->makeDoctor($cardiology, 'Dr. A');
        $doctorB = $this->makeDoctor($neurology, 'Dr. B');
        $patientOne = $this->makePatient('Patient One', '9822012345');
        $patientTwo = $this->makePatient('Patient Two', '9822012346');
        $today = today()->toDateString();

        $this->post(route('clinic.appointments.store'), [
            'patient_id' => $patientOne->id,
            'doctor_id' => $doctorA->id,
            'appointment_date' => $today,
            'reason' => 'chest pain',
        ])->assertRedirect(route('clinic.today', ['date' => $today]));

        $first = Appointment::orderBy('id')->firstOrFail();
        $this->assertSame($doctorA->id, $first->doctor_id);
        $this->assertSame($cardiology->id, $first->department_id);
        $this->assertSame(1, $first->token);

        // Tokens stay global per day across doctors.
        $second = app(AppointmentService::class)->book($patientTwo, $today, '11:00', 'headache', $doctorB->id);
        $this->assertSame(2, $second->token);
        $this->assertSame($neurology->id, $second->department_id);

        // Reassigning doctor/department keeps the token for the same date.
        $this->get(route('clinic.appointments.edit', $first))->assertOk()->assertSee('Dr. A');
        $this->put(route('clinic.appointments.update', $first), [
            'doctor_id' => $doctorB->id,
            'department_id' => $neurology->id,
            'appointment_date' => $today,
            'time' => '12:30',
            'reason' => 'reassigned',
        ])->assertRedirect(route('clinic.today', ['date' => $today]));

        $first->refresh();
        $this->assertSame($doctorB->id, $first->doctor_id);
        $this->assertSame($neurology->id, $first->department_id);
        $this->assertSame('12:30', $first->time);
        $this->assertSame('reassigned', $first->reason);
        $this->assertSame(1, $first->token);

        // Clearing the assignment is allowed.
        $this->put(route('clinic.appointments.update', $first), [
            'doctor_id' => '',
            'department_id' => '',
            'appointment_date' => $today,
        ])->assertRedirect(route('clinic.today', ['date' => $today]));

        $first->refresh();
        $this->assertNull($first->doctor_id);
        $this->assertNull($first->department_id);
    }

    public function test_booking_and_reschedule_reject_inactive_or_cross_tenant_assignments(): void
    {
        [$tenant] = $this->clinicShop();
        $activeDepartment = $this->makeDepartment('Active Dept');
        $inactiveDepartment = $this->makeDepartment('Inactive Dept', ['is_active' => false]);
        $activeDoctor = $this->makeDoctor($activeDepartment, 'Dr. Active');
        $inactiveDoctor = $this->makeDoctor($activeDepartment, 'Dr. Inactive', ['is_active' => false]);
        $patient = $this->makePatient();
        $today = today()->toDateString();

        $this->post(route('clinic.appointments.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $inactiveDoctor->id,
            'appointment_date' => $today,
        ])->assertSessionHasErrors('doctor_id');
        $this->assertSame(0, Appointment::count());

        $this->post(route('clinic.appointments.store'), [
            'patient_id' => $patient->id,
            'department_id' => $inactiveDepartment->id,
            'appointment_date' => $today,
        ])->assertSessionHasErrors('department_id');
        $this->assertSame(0, Appointment::count());

        $other = $this->makeTenant('Other Hospital');
        app(TenantContext::class)->set($other);
        $otherDepartment = $this->makeDepartment('Other Dept');
        $otherDoctor = $this->makeDoctor($otherDepartment, 'Dr. Other');
        app(TenantContext::class)->set($tenant);

        $this->post(route('clinic.appointments.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $otherDoctor->id,
            'appointment_date' => $today,
        ])->assertSessionHasErrors('doctor_id');
        $this->assertSame(0, Appointment::count());

        $service = app(AppointmentService::class);

        try {
            $service->book($patient, $today, null, null, $inactiveDoctor->id);
            $this->fail('Inactive doctor should be rejected.');
        } catch (ClinicRule $e) {
            $this->assertSame('bad_doctor', $e->key);
        }

        try {
            $service->book($patient, $today, null, null, $activeDoctor->id, $inactiveDepartment->id);
            $this->fail('Inactive department should be rejected.');
        } catch (ClinicRule $e) {
            $this->assertSame('bad_department', $e->key);
        }
        $this->assertSame(0, Appointment::count());

        $appointment = $service->book($patient, $today, null, null, $activeDoctor->id, $activeDepartment->id);

        $this->put(route('clinic.appointments.update', $appointment), [
            'doctor_id' => $inactiveDoctor->id,
            'department_id' => $activeDepartment->id,
            'appointment_date' => $today,
        ])->assertSessionHasErrors('doctor_id');
        $appointment->refresh();
        $this->assertSame($activeDoctor->id, $appointment->doctor_id);
        $this->assertSame($activeDepartment->id, $appointment->department_id);

        $this->put(route('clinic.appointments.update', $appointment), [
            'doctor_id' => $activeDoctor->id,
            'department_id' => $inactiveDepartment->id,
            'appointment_date' => $today,
        ])->assertSessionHasErrors('department_id');
        $appointment->refresh();
        $this->assertSame($activeDepartment->id, $appointment->department_id);

        try {
            $service->reschedule($appointment, $today, null, null, ['doctor_id' => $inactiveDoctor->id]);
            $this->fail('Inactive doctor should be rejected.');
        } catch (ClinicRule $e) {
            $this->assertSame('bad_doctor', $e->key);
        }
        $this->assertSame($activeDoctor->id, $appointment->fresh()->doctor_id);
    }

    public function test_consultation_bills_fee_catalogue_services_and_custom_line_with_gst(): void
    {
        $this->clinicShop();
        $department = $this->makeDepartment('Diagnostics');
        $doctor = $this->makeDoctor($department, 'Dr. Billing Rao', ['consultation_fee_paise' => 50000]);
        $blood = $this->makeService($department, 'Blood Test', ['price_paise' => 20000, 'gst_rate' => '5']);
        $xray = $this->makeService($department, 'X-Ray', ['price_paise' => 30000, 'gst_rate' => '12']);
        $inactive = $this->makeService($department, 'Old Service', [
            'price_paise' => 9000,
            'gst_rate' => '18',
            'is_active' => false,
        ]);
        $patient = $this->makePatient();

        $appointment = app(AppointmentService::class)->book(
            $patient,
            today()->toDateString(),
            null,
            'checkup',
            $doctor->id,
        );
        $this->assertSame($department->id, $appointment->department_id);

        $this->get(route('clinic.consult.create', $appointment))
            ->assertOk()
            ->assertSee('Blood Test')
            ->assertSee('X-Ray')
            ->assertDontSee('Old Service');

        $this->post(route('clinic.consult.store', $appointment), [
            'complaints' => 'Fatigue',
            'diagnosis' => 'Anemia',
            'prescription' => 'Iron tablets',
            'fee' => '400',
            'gst_rate' => '5',
            'pay_mode' => 'cash',
            'services' => [
                ['clinic_service_id' => $blood->id, 'qty' => '2'],
                ['clinic_service_id' => $xray->id, 'qty' => '1'],
            ],
            'custom_service' => [
                'name' => 'Dressing',
                'price' => '100',
                'qty' => '2',
                'gst_rate' => '0',
            ],
        ])->assertRedirect(route('clinic.visits.show', Visit::sole()));

        $visit = Visit::with(['services', 'invoice.items'])->sole();
        $this->assertSame($doctor->id, $visit->doctor_id);
        $this->assertSame($department->id, $visit->department_id);
        $this->assertSame(40000, $visit->consultation_fee_paise);
        $this->assertSame(130000, $visit->fee_paise);
        $this->assertSame('5.00', (string) $visit->gst_rate);

        $this->assertCount(3, $visit->services);
        $rows = $visit->services->keyBy('name');
        $this->assertSame($blood->id, $rows['Blood Test']->clinic_service_id);
        $this->assertSame(20000, $rows['Blood Test']->price_paise);
        $this->assertSame(2, $rows['Blood Test']->qty);
        $this->assertSame('5.00', (string) $rows['Blood Test']->gst_rate);
        $this->assertSame($xray->id, $rows['X-Ray']->clinic_service_id);
        $this->assertSame(30000, $rows['X-Ray']->price_paise);
        $this->assertSame(1, $rows['X-Ray']->qty);
        $this->assertNull($rows['Dressing']->clinic_service_id);
        $this->assertSame(10000, $rows['Dressing']->price_paise);
        $this->assertSame(2, $rows['Dressing']->qty);

        $expected = InvoiceCalculator::calculate([
            ['description' => 'Fee', 'qty' => 1, 'rate' => '400', 'gst_rate' => '5', 'hsn_sac_code' => '9999'],
            ['description' => 'Blood Test', 'qty' => 2, 'rate' => '200', 'gst_rate' => '5', 'hsn_sac_code' => '9999'],
            ['description' => 'X-Ray', 'qty' => 1, 'rate' => '300', 'gst_rate' => '12', 'hsn_sac_code' => '9999'],
            ['description' => 'Dressing', 'qty' => 2, 'rate' => '100', 'gst_rate' => '0', 'hsn_sac_code' => '9999'],
        ]);
        $invoice = $visit->invoice;
        $this->assertSame(130000, $invoice->subtotal_paise);
        $this->assertSame(7600, $invoice->tax_paise);
        $this->assertSame(137600, $invoice->total_paise);
        $this->assertSame($expected['total_paise'], $invoice->total_paise);
        $this->assertCount(4, $invoice->items);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame(137600, (int) Payment::sum('amount_paise'));
        $this->assertSame(0, app(LedgerService::class)->balance($patient->party));

        // An inactive catalogue service is rejected and creates no visit.
        $secondAppointment = app(AppointmentService::class)->book(
            $patient,
            today()->toDateString(),
            null,
            null,
            $doctor->id,
        );
        $this->from(route('clinic.today'))
            ->post(route('clinic.consult.store', $secondAppointment), [
                'fee' => '400',
                'pay_mode' => 'cash',
                'services' => [
                    ['clinic_service_id' => $inactive->id, 'qty' => '1'],
                ],
            ])->assertRedirect(route('clinic.today'))
            ->assertSessionHasErrors('services');

        $this->assertSame(1, Visit::count());
    }

    public function test_consultation_inherits_inactive_assignment_but_rejects_explicit_inactive_selection(): void
    {
        $this->clinicShop();
        $cardiology = $this->makeDepartment('Cardiology');
        $doctor = $this->makeDoctor($cardiology, 'Dr. Retired');
        $activeDoctor = $this->makeDoctor($cardiology, 'Dr. Current');
        $activeDepartment = $this->makeDepartment('General');
        $inactiveDepartment = $this->makeDepartment('Closed Unit', ['is_active' => false]);
        $patient = $this->makePatient();
        $book = app(AppointmentService::class);

        $inherited = $book->book($patient, today()->toDateString(), null, null, $doctor->id);
        $explicit = $book->book($patient, today()->toDateString(), null, null, $doctor->id);
        $unassigned = $book->book($patient, today()->toDateString(), null, null);

        // Both are deactivated after booking.
        $doctor->update(['is_active' => false]);
        $cardiology->update(['is_active' => false]);

        $this->post(route('clinic.consult.store', $inherited), [
            'diagnosis' => 'Follow-up',
            'fee' => '300',
            'pay_mode' => 'cash',
        ])->assertRedirect(route('clinic.visits.show', Visit::sole()));

        $visit = Visit::sole();
        $this->assertSame($doctor->id, $visit->doctor_id);
        $this->assertSame($cardiology->id, $visit->department_id);
        $this->assertSame($doctor->id, $inherited->fresh()->doctor_id);
        $this->assertSame($cardiology->id, $inherited->fresh()->department_id);

        // Explicitly selecting an inactive doctor or department is rejected.
        $this->from(route('clinic.consult.create', $explicit))
            ->post(route('clinic.consult.store', $explicit), [
                'doctor_id' => $doctor->id,
                'fee' => '300',
                'pay_mode' => 'cash',
            ])->assertSessionHasErrors('doctor_id');

        $this->from(route('clinic.consult.create', $explicit))
            ->post(route('clinic.consult.store', $explicit), [
                'doctor_id' => $activeDoctor->id,
                'department_id' => $inactiveDepartment->id,
                'fee' => '300',
                'pay_mode' => 'cash',
            ])->assertSessionHasErrors('department_id');

        $this->assertSame(1, Visit::count());
        $this->assertSame('booked', $explicit->fresh()->status);

        // Service-level guards also reject explicit inactive ids.
        $service = app(ConsultationService::class);

        try {
            $service->complete($unassigned, [], 0, 'cash', 'Fee', '0', [], $doctor->id);
            $this->fail('Inactive doctor should be rejected.');
        } catch (ClinicRule $e) {
            $this->assertSame('bad_doctor', $e->key);
        }

        try {
            $service->complete($unassigned, [], 0, 'cash', 'Fee', '0', [], $activeDoctor->id, $inactiveDepartment->id);
            $this->fail('Inactive department should be rejected.');
        } catch (ClinicRule $e) {
            $this->assertSame('bad_department', $e->key);
        }
        $this->assertSame(1, Visit::count());
        $this->assertSame('booked', $unassigned->fresh()->status);

        $completed = $service->complete($unassigned, [], 0, 'cash', 'Fee', '0', [], $activeDoctor->id, $activeDepartment->id);
        $this->assertSame($activeDoctor->id, $completed->doctor_id);
        $this->assertSame($activeDepartment->id, $completed->department_id);
        $this->assertSame('done', $unassigned->fresh()->status);
    }

    public function test_patient_profile_fields_are_saved_shown_and_validated(): void
    {
        $this->clinicShop();

        $this->post(route('clinic.patients.store'), [
            'name' => 'Asha Kulkarni',
            'phone' => '9822012345',
            'age' => '35',
            'sex' => 'female',
            'address' => 'Pune',
            'allergies' => 'Dust',
            'blood_group' => 'O+',
            'emergency_contact_name' => '  Ravi Kulkarni  ',
            'emergency_contact_phone' => '9890012345',
        ])->assertRedirect();

        $patient = Patient::with('party')->sole();
        $this->assertSame('O+', $patient->blood_group);
        $this->assertSame('Ravi Kulkarni', $patient->emergency_contact_name);
        $this->assertSame('9890012345', $patient->emergency_contact_phone);

        $this->get(route('clinic.patients.show', $patient))
            ->assertOk()
            ->assertSee('O+')
            ->assertSee('Ravi Kulkarni')
            ->assertSee('9890012345');

        $this->post(route('clinic.patients.store'), [
            'name' => 'Invalid Blood Group',
            'blood_group' => 'ZZ',
        ])->assertSessionHasErrors('blood_group');
        $this->assertSame(1, Patient::count());

        $this->put(route('clinic.patients.update', $patient), [
            'name' => 'Asha Kulkarni',
            'phone' => '9822012345',
            'age' => '36',
            'sex' => 'female',
            'address' => 'Pune',
            'allergies' => 'Dust',
            'blood_group' => 'AB-',
            'emergency_contact_name' => 'Suresh Kulkarni',
            'emergency_contact_phone' => '9890012346',
        ])->assertRedirect(route('clinic.patients.show', $patient));

        $patient->refresh();
        $this->assertSame('AB-', $patient->blood_group);
        $this->assertSame('Suresh Kulkarni', $patient->emergency_contact_name);
        $this->assertSame('9890012346', $patient->emergency_contact_phone);

        $this->get(route('clinic.patients.show', $patient))
            ->assertOk()
            ->assertSee('AB-')
            ->assertSee('Suresh Kulkarni');

        $this->put(route('clinic.patients.update', $patient), [
            'name' => 'Asha Kulkarni',
            'blood_group' => 'NOPE',
        ])->assertSessionHasErrors('blood_group');
    }

    public function test_public_clinic_catalogue_shows_active_hospital_profile_without_tenant_context(): void
    {
        $tenant = $this->makeTenant('Sunrise Hospital', 'clinic');
        app(TenantContext::class)->set($tenant);

        $cardiology = $this->makeDepartment('Cardiology', ['description' => 'Heart care']);
        $this->makeDepartment('Closed Wing', ['is_active' => false]);
        $this->makeDoctor($cardiology, 'Dr. Kavita Rao', [
            'specialization' => 'Interventional Cardiologist',
            'qualification' => 'MD, DM',
            'experience_years' => 15,
            'consultation_fee_paise' => 50000,
            'bio' => 'Treats complex heart conditions.',
            'availability' => 'Mon-Sat 10am-2pm',
        ]);
        $this->makeDoctor($cardiology, 'Dr. Hidden Rao', ['is_active' => false]);
        $this->makeService($cardiology, 'ECG', [
            'description' => 'Heart rhythm test',
            'price_paise' => 15000,
            'gst_rate' => '5',
        ]);
        $this->makeService($cardiology, 'Old Package', ['is_active' => false]);

        Entry::create([
            'profile_name' => 'Health Checkup Package',
            'company_name' => 'Sunrise Hospital',
            'description' => 'Annual preventive package',
            'price_paise' => 250000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Public catalogue routes must work with no active tenant context.
        app(TenantContext::class)->forget();

        $this->get('/catalog/' . $tenant->slug)
            ->assertOk()
            ->assertSee('Cardiology')
            ->assertSee('Heart care')
            ->assertSee('Dr. Kavita Rao')
            ->assertSee('Interventional Cardiologist')
            ->assertSee('MD, DM')
            ->assertSee(__('catalogue.experience_years', ['years' => 15]))
            ->assertSee(Money::inr(50000))
            ->assertSee('ECG')
            ->assertSee('Heart rhythm test')
            ->assertSee(Money::inr(15000))
            ->assertSee('Health Checkup Package')
            ->assertSee(__('catalogue.departments_title'))
            ->assertSee(__('catalogue.doctors_title'))
            ->assertSee(__('catalogue.services_title'))
            ->assertSee(__('catalogue.offerings_title'))
            ->assertDontSee('Closed Wing')
            ->assertDontSee('Dr. Hidden Rao')
            ->assertDontSee('Old Package');
    }

    public function test_public_clinic_catalogue_price_toggle_and_tenant_isolation(): void
    {
        $tenantA = $this->makeTenant('Hospital A', 'clinic');
        app(TenantContext::class)->set($tenantA);
        $departmentA = $this->makeDepartment('Cardiology A');
        $this->makeDoctor($departmentA, 'Dr. Alpha', ['consultation_fee_paise' => 50000]);
        $this->makeService($departmentA, 'Alpha Scan', ['price_paise' => 15000]);

        $tenantB = $this->makeTenant('Hospital B', 'clinic');
        app(TenantContext::class)->set($tenantB);
        $departmentB = $this->makeDepartment('Neurology B');
        $this->makeDoctor($departmentB, 'Dr. Beta', ['consultation_fee_paise' => 70000]);
        $this->makeService($departmentB, 'Beta Scan', ['price_paise' => 25000]);

        $tenantA->update(['catalog_show_prices' => false]);
        app(TenantContext::class)->forget();

        $this->get('/catalog/' . $tenantA->slug)
            ->assertOk()
            ->assertSee('Dr. Alpha')
            ->assertSee('Alpha Scan')
            ->assertSee(__('catalogue.price_on_enquiry'))
            ->assertDontSee(Money::inr(50000))
            ->assertDontSee(Money::inr(15000))
            ->assertDontSee('Neurology B')
            ->assertDontSee('Dr. Beta')
            ->assertDontSee('Beta Scan');

        $tenantA->update(['catalog_show_prices' => true]);

        $this->get('/catalog/' . $tenantA->slug)
            ->assertOk()
            ->assertSee(Money::inr(50000))
            ->assertSee(Money::inr(15000));
    }

    public function test_public_clinic_catalogue_themes_and_spotlight_hero_selection(): void
    {
        Storage::fake('local');
        $tenant = $this->makeTenant('Theme Hospital', 'clinic', ['catalog_theme' => 'spotlight']);
        app(TenantContext::class)->set($tenant);

        $department = $this->makeDepartment('Cardiology');
        $doctor = $this->makeDoctor($department, 'Dr. Spotlight', [
            'photo_path' => 'clinic/doctors/' . $tenant->id . '/doctor.jpg',
        ]);
        Storage::disk('local')->put($doctor->photo_path, 'fake-doctor-jpeg');

        $entry = Entry::create([
            'profile_name' => 'Featured Package',
            'company_name' => 'Theme Hospital',
            'photo_path' => 'catalogue/' . $tenant->id . '/entry.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        Storage::disk('local')->put($entry->photo_path, 'fake-entry-jpeg');

        app(TenantContext::class)->forget();

        $this->get('/catalog/' . $tenant->slug)
            ->assertOk()
            ->assertSee('theme-spotlight')
            ->assertSee(__('catalogue.theme_short_spotlight'))
            ->assertSee(
                '<img class="cat-hero-bg" src="' . route('catalogue.public.doctor-photo', [$tenant->slug, $doctor->id]) . '" alt="">',
                false,
            );

        foreach (['classic', 'modern', 'minimal', 'bold', 'spotlight'] as $theme) {
            $tenant->update(['catalog_theme' => $theme]);

            $this->get('/catalog/' . $tenant->slug)
                ->assertOk()
                ->assertSee('theme-' . $theme)
                ->assertSee(__('catalogue.theme_short_' . $theme));
        }

        // Without a doctor photo, the spotlight hero falls back to the entry photo.
        app(TenantContext::class)->set($tenant);
        $doctor->update(['photo_path' => null]);
        app(TenantContext::class)->forget();

        $this->get('/catalog/' . $tenant->slug)
            ->assertOk()
            ->assertSee(
                '<img class="cat-hero-bg" src="' . route('catalogue.public.photo', [$tenant->slug, $entry->id]) . '" alt="">',
                false,
            );
    }

    public function test_doctor_photo_route_is_gated_by_publication_status_and_active_doctor(): void
    {
        Storage::fake('local');
        $tenant = $this->makeTenant('Photo Hospital', 'clinic');
        app(TenantContext::class)->set($tenant);
        $department = $this->makeDepartment('Cardiology');

        $doctor = $this->makeDoctor($department, 'Dr. Visible', [
            'photo_path' => 'clinic/doctors/' . $tenant->id . '/visible.jpg',
        ]);
        Storage::disk('local')->put($doctor->photo_path, 'fake-jpeg');

        $inactiveDoctor = $this->makeDoctor($department, 'Dr. Inactive', [
            'photo_path' => 'clinic/doctors/' . $tenant->id . '/inactive.jpg',
            'is_active' => false,
        ]);
        Storage::disk('local')->put($inactiveDoctor->photo_path, 'fake-jpeg');

        $missingFileDoctor = $this->makeDoctor($department, 'Dr. Missing File', [
            'photo_path' => 'clinic/doctors/' . $tenant->id . '/missing.jpg',
        ]);

        $otherTenant = $this->makeTenant('Other Photo Hospital', 'clinic');
        app(TenantContext::class)->set($otherTenant);
        $otherDoctor = $this->makeDoctor(null, 'Dr. Other', [
            'photo_path' => 'clinic/doctors/' . $otherTenant->id . '/other.jpg',
        ]);
        Storage::disk('local')->put($otherDoctor->photo_path, 'fake-jpeg');

        app(TenantContext::class)->forget();

        $this->get(route('catalogue.public.doctor-photo', [$tenant->slug, $doctor->id]))->assertOk();
        $this->get(route('catalogue.public.doctor-photo', [$tenant->slug, $inactiveDoctor->id]))->assertNotFound();
        $this->get(route('catalogue.public.doctor-photo', [$tenant->slug, $missingFileDoctor->id]))->assertNotFound();
        $this->get(route('catalogue.public.doctor-photo', [$tenant->slug, $otherDoctor->id]))->assertNotFound();

        $tenant->update(['catalog_published' => false]);
        $this->get(route('catalogue.public.doctor-photo', [$tenant->slug, $doctor->id]))->assertNotFound();
    }

    public function test_retail_catalogue_does_not_render_hospital_sections(): void
    {
        $tenant = $this->makeTenant('Retail Shop', 'retail');
        app(TenantContext::class)->set($tenant);

        Entry::create([
            'profile_name' => 'Cotton Saree',
            'company_name' => 'Retail Shop',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Even if clinic tables have rows for a non-clinic tenant, they stay hidden.
        $department = $this->makeDepartment('Hidden Retail Dept');
        $this->makeDoctor($department, 'Dr. Hidden Retail');
        $this->makeService($department, 'Hidden Retail Service');

        app(TenantContext::class)->forget();

        $this->get('/catalog/' . $tenant->slug)
            ->assertOk()
            ->assertSee('Cotton Saree')
            ->assertDontSee('Hidden Retail Dept')
            ->assertDontSee('Dr. Hidden Retail')
            ->assertDontSee('Hidden Retail Service')
            ->assertDontSee(__('catalogue.departments_title'))
            ->assertDontSee(__('catalogue.doctors_title'))
            ->assertDontSee(__('catalogue.services_title'));
    }

    public function test_hospital_translations_exist_and_localized_pages_render(): void
    {
        $keys = [
            // clinic
            'clinic.department', 'clinic.departments', 'clinic.departments_title', 'clinic.any_department',
            'clinic.new_department', 'clinic.edit_department', 'clinic.department_name',
            'clinic.department_description', 'clinic.department_saved', 'clinic.department_deleted',
            'clinic.department_delete_blocked', 'clinic.department_delete_confirm', 'clinic.no_departments',
            'clinic.doctor', 'clinic.doctors', 'clinic.doctors_title', 'clinic.any_doctor',
            'clinic.new_doctor', 'clinic.edit_doctor', 'clinic.doctor_name', 'clinic.specialization',
            'clinic.qualification', 'clinic.registration_no', 'clinic.experience_years', 'clinic.bio',
            'clinic.availability', 'clinic.availability_placeholder', 'clinic.photo', 'clinic.remove_photo',
            'clinic.doctor_saved', 'clinic.doctor_deleted', 'clinic.doctor_delete_blocked',
            'clinic.doctor_delete_confirm', 'clinic.no_doctors', 'clinic.services', 'clinic.services_title',
            'clinic.new_service', 'clinic.edit_service', 'clinic.service_name', 'clinic.service_description',
            'clinic.service_price', 'clinic.service_gst', 'clinic.service_saved', 'clinic.service_deleted',
            'clinic.service_delete_blocked', 'clinic.service_delete_confirm', 'clinic.no_services',
            'clinic.services_for_visit', 'clinic.custom_service', 'clinic.qty', 'clinic.visit_charges',
            'clinic.services_total', 'clinic.visit_total', 'clinic.sort_order', 'clinic.active',
            'clinic.rule_bad_doctor', 'clinic.rule_bad_department', 'clinic.rule_bad_service',
            'clinic.blood_group', 'clinic.emergency_contact', 'clinic.emergency_contact_name',
            'clinic.emergency_contact_phone',
            // catalogue
            'catalogue.landing_settings', 'catalogue.landing_settings_hint', 'catalogue.theme',
            'catalogue.theme_classic', 'catalogue.theme_modern', 'catalogue.theme_minimal',
            'catalogue.theme_bold', 'catalogue.theme_spotlight', 'catalogue.theme_short_classic',
            'catalogue.theme_short_modern', 'catalogue.theme_short_minimal', 'catalogue.theme_short_bold',
            'catalogue.theme_short_spotlight', 'catalogue.theme_badge', 'catalogue.hero_title',
            'catalogue.tagline', 'catalogue.tagline_placeholder', 'catalogue.cta_label',
            'catalogue.cta_placeholder', 'catalogue.contact_us', 'catalogue.get_in_touch',
            'catalogue.contact_email', 'catalogue.whatsapp_number', 'catalogue.contact_address',
            'catalogue.about_us', 'catalogue.about_placeholder', 'catalogue.map_embed_url',
            'catalogue.map_embed_help', 'catalogue.show_prices', 'catalogue.save_landing_settings',
            'catalogue.open_landing_page', 'catalogue.settings_updated', 'catalogue.default_tagline',
            'catalogue.offerings_title', 'catalogue.offerings_subtitle', 'catalogue.details',
            'catalogue.item_enquiry', 'catalogue.item_enquiry_message', 'catalogue.whatsapp',
            'catalogue.call', 'catalogue.address', 'catalogue.contact_phone', 'catalogue.contact_empty',
            'catalogue.send_enquiry_title', 'catalogue.contact_placeholder', 'catalogue.location',
            'catalogue.map_title', 'catalogue.departments_title', 'catalogue.departments_subtitle',
            'catalogue.doctors_title', 'catalogue.doctors_subtitle', 'catalogue.services_title',
            'catalogue.services_subtitle', 'catalogue.experience_years', 'catalogue.consultation_fee',
            'catalogue.availability', 'catalogue.qualification', 'catalogue.no_doctors',
        ];

        $allowedSameAsEnglish = ['clinic.service_gst', 'catalogue.whatsapp'];

        foreach ($keys as $key) {
            $english = trans($key, [], 'en');
            $this->assertIsString($english, "Translation {$key} missing for en.");
            $this->assertNotSame($key, $english, "Translation {$key} missing for en.");
            $this->assertNotSame('', trim($english), "Translation {$key} is empty for en.");

            foreach (['mr', 'hi'] as $locale) {
                $value = trans($key, [], $locale);
                $this->assertIsString($value, "Translation {$key} missing for {$locale}.");
                $this->assertNotSame($key, $value, "Translation {$key} missing for {$locale}.");
                $this->assertNotSame('', trim($value), "Translation {$key} is empty for {$locale}.");

                if (! in_array($key, $allowedSameAsEnglish, true)) {
                    $this->assertNotSame($english, $value, "Translation {$key} for {$locale} is identical to English.");
                }
            }
        }

        $tenant = $this->makeTenant('Localized Hospital', 'clinic');
        app(TenantContext::class)->set($tenant);
        $this->makeDepartment('Cardiology');
        $user = $this->makeUser($tenant);

        $this->withSession(['locale' => 'mr'])
            ->get('/catalog/' . $tenant->slug)
            ->assertOk()
            ->assertSee(trans('catalogue.departments_title', [], 'mr'));

        $this->withSession(['locale' => 'hi'])
            ->get('/catalog/' . $tenant->slug)
            ->assertOk()
            ->assertSee(trans('catalogue.departments_title', [], 'hi'));

        $this->actingAs($user)
            ->withSession(['locale' => 'mr'])
            ->get(route('clinic.departments.index'))
            ->assertOk()
            ->assertSee(trans('clinic.departments_title', [], 'mr'));

        $this->actingAs($user)
            ->withSession(['locale' => 'hi'])
            ->get(route('clinic.departments.index'))
            ->assertOk()
            ->assertSee(trans('clinic.departments_title', [], 'hi'));
    }
}
