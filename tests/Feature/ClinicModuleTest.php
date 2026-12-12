<?php

namespace Tests\Feature;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Patient;
use App\Clinic\Models\Visit;
use App\Clinic\Services\AppointmentService;
use App\Clinic\Services\ClinicRule;
use App\Clinic\Services\ConsultationService;
use App\Clinic\Services\PatientService;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LedgerService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicModuleTest extends TestCase
{
    use RefreshDatabase;

    private function clinic(string $name = 'Dr. Joshi Clinic'): Tenant
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => strtolower(str_replace([' ', '.'], '-', $name)), 'business_type' => 'clinic']);
        app(TenantContext::class)->set($tenant);

        return $tenant;
    }

    private function patient(string $name = 'Suresh Patil', string $phone = '9822012345'): Patient
    {
        return app(PatientService::class)->create($name, $phone, 40, 'male', null, 'Penicillin');
    }

    public function test_tokens_run_per_day_and_restart_each_date(): void
    {
        $this->clinic();
        $svc = app(AppointmentService::class);
        $a = $this->patient('A');
        $b = $this->patient('B');
        $today = today()->toDateString();
        $tomorrow = today()->addDay()->toDateString();

        $this->assertSame(1, $svc->book($a, $today, null, 'fever')->token);
        $this->assertSame(2, $svc->book($b, $today, '10:30', null)->token);
        $this->assertSame(1, $svc->book($a, $tomorrow, null, null)->token);
    }

    public function test_patients_with_the_same_phone_keep_separate_records(): void
    {
        $this->clinic();
        $this->patient('Father', '9822012345');
        $this->patient('Son', '9822012345');

        $this->assertSame(2, Patient::count());
        $this->assertSame(2, \App\Models\Party::count());
    }

    public function test_consultation_creates_visit_invoice_and_cash_payment(): void
    {
        $this->clinic();
        $patient = $this->patient();
        $appt = app(AppointmentService::class)->book($patient, today()->toDateString(), null, 'cough');

        $visit = app(ConsultationService::class)->complete(
            $appt,
            ['diagnosis' => 'Viral fever', 'prescription' => 'Tab Paracetamol 500mg TDS x 3 days', 'follow_up_on' => today()->addDays(5)->toDateString()],
            30000, 'cash', 'Consultation fee',
        );

        $this->assertSame('done', $appt->fresh()->status);
        $this->assertSame(30000, $visit->fee_paise);
        $this->assertSame('pending', $visit->follow_up_status);
        $this->assertSame(Invoice::STATUS_PAID, $visit->invoice->status);
        $this->assertSame(30000, (int) Payment::sum('amount_paise'));
        $this->assertSame(0, app(LedgerService::class)->balance($patient->party));
    }

    public function test_unpaid_fee_stays_due_and_zero_fee_makes_no_invoice(): void
    {
        $this->clinic();
        $svc = app(ConsultationService::class);
        $book = app(AppointmentService::class);

        $p1 = $this->patient('Due Patient', '9890012345');
        $visit = $svc->complete($book->book($p1, today()->toDateString(), null, null), [], 25000, 'unpaid', 'Consultation fee');
        $this->assertSame(Invoice::STATUS_UNPAID, $visit->invoice->status);
        $this->assertSame(25000, app(LedgerService::class)->balance($p1->party));

        $p2 = $this->patient('Free Follow-up', '9923012345');
        $free = $svc->complete($book->book($p2, today()->toDateString(), null, null), [], 0, 'cash', 'Consultation fee');
        $this->assertNull($free->invoice_id);
        $this->assertNull($free->follow_up_status);
        $this->assertSame(1, Invoice::count());
    }

    public function test_closed_or_cancelled_appointments_cannot_be_consulted(): void
    {
        $this->clinic();
        $patient = $this->patient();
        $book = app(AppointmentService::class);
        $svc = app(ConsultationService::class);

        $appt = $book->book($patient, today()->toDateString(), null, null);
        $book->changeStatus($appt, 'cancelled');

        $this->expectException(ClinicRule::class);
        $svc->complete($appt->fresh(), [], 0, 'cash', 'Fee');
    }

    public function test_status_changes_follow_the_allowed_flow(): void
    {
        $this->clinic();
        $book = app(AppointmentService::class);
        $appt = $book->book($this->patient(), today()->toDateString(), null, null);

        $book->changeStatus($appt, 'arrived');
        $this->assertSame('arrived', $appt->fresh()->status);

        $this->expectException(ClinicRule::class);
        $book->changeStatus($appt->fresh(), 'no_show');
    }

    public function test_module_is_hidden_from_other_types_and_patients_are_isolated(): void
    {
        $shop = Tenant::create(['name' => 'Shop', 'slug' => 'shop', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $shop->id, 'name' => 'Owner', 'phone' => '919876543210', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('clinic.today'))->assertNotFound();

        $a = $this->clinic('Clinic A');
        $this->patient('Secret Patient');

        $b = Tenant::create(['name' => 'Clinic B', 'slug' => 'clinic-b', 'business_type' => 'clinic']);
        $doctorB = User::create(['tenant_id' => $b->id, 'name' => 'Dr B', 'phone' => '919876500003', 'password' => 'secret-pass-1']);

        $this->actingAs($doctorB)->get(route('clinic.patients.index'))->assertOk()->assertDontSee('Secret Patient');
        $this->actingAs($doctorB)->get(route('clinic.today'))->assertOk();
    }
}
