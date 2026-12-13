<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Enrollment;
use App\Coaching\Models\Student;
use App\Coaching\Models\Test;
use App\Coaching\Services\AttendanceService;
use App\Coaching\Services\BillingService;
use App\Coaching\Services\ResultService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachingModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $guardian;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Classes', 'slug' => 'classes', 'business_type' => 'coaching']);
        app(TenantContext::class)->set($this->tenant);
        $this->guardian = Party::create(['name' => 'Parent', 'phone' => '9822012345']);
        $this->batch = Batch::create(['name' => '10th Morning', 'fee_paise' => 100000, 'gst_rate' => 0]);
    }

    private function student(string $name, string $joinedOn, int $discount = 0, ?Party $guardian = null): Student
    {
        $s = Student::create(['party_id' => ($guardian ?? $this->guardian)->id, 'name' => $name]);
        Enrollment::create([
            'student_id' => $s->id, 'batch_id' => $this->batch->id,
            'joined_on' => $joinedOn, 'discount_paise' => $discount,
        ]);

        return $s;
    }

    public function test_monthly_billing_one_invoice_per_guardian_with_siblings_and_idempotent(): void
    {
        $this->student('Kid One', '2026-11-01');
        $this->student('Kid Two', '2026-11-01');

        $svc = app(BillingService::class);
        $first = $svc->generateMonthly('2026-12', '2026-12-01');
        $this->assertSame(1, $first['created']);
        $this->assertSame(200000, $first['total_paise']);
        $this->assertSame(1, Invoice::count());
        $this->assertCount(2, Invoice::first()->items);

        $second = $svc->generateMonthly('2026-12', '2026-12-01');
        $this->assertSame(0, $second['created']);
        $this->assertSame(1, $second['already_billed']);
        $this->assertSame(1, Invoice::count());
    }

    public function test_pro_rated_joiner_and_scholarship_discount(): void
    {
        // Joins Dec 16 of 31 days => 16 days => round(100000*16/31)=51613; discount 10000.
        $this->student('Late Joiner', '2026-12-16', 10000);
        $result = app(BillingService::class)->generateMonthly('2026-12', '2026-12-01');
        $this->assertSame(41613, $result['total_paise']);
        $inv = Invoice::first();
        $this->assertSame(51613, $inv->items()->first()->amount_paise);
        $this->assertSame('scholarship', $inv->adjustments()->first()->reason);
    }

    public function test_instalment_charge_with_custom_due_date(): void
    {
        $inv = app(BillingService::class)->chargeInstalment($this->guardian, 500, '2026-12-20', 'Term instalment 1', '2026-12-01');
        $this->assertSame('2026-12-20', $inv->due_date->toDateString());
        $this->assertSame(50000, $inv->total_paise);
    }

    public function test_attendance_absent_and_low_attendance(): void
    {
        $a = $this->student('Present Kid', '2026-11-01');
        $b = $this->student('Absent Kid', '2026-11-01', 0, Party::create(['name' => 'Other Parent', 'phone' => '9890098900']));
        $svc = app(AttendanceService::class);
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'] as $day) {
            $svc->mark($this->batch->id, $day, [$a->id => true, $b->id => $day === '2026-12-01']);
        }
        $absent = $svc->absentWithLinks('2026-12-04');
        $this->assertCount(1, $absent);
        $this->assertSame($b->id, $absent[0]['student']->id);
        $this->assertNotNull($absent[0]['link']);

        $low = $svc->lowAttendance('2026-12');
        $this->assertCount(1, $low);
        $this->assertSame($b->id, $low[0]['student']->id);
        $this->assertSame(25.0, $low[0]['pct']);
    }

    public function test_results_rank_ties_and_whatsapp(): void
    {
        $a = $this->student('Top', '2026-11-01');
        $b = $this->student('Second A', '2026-11-01');
        $c = $this->student('Second B', '2026-11-01', 0, Party::create(['name' => 'P2', 'phone' => '9890098901']));
        $test = Test::create(['batch_id' => $this->batch->id, 'name' => 'Unit 1', 'on_date' => '2026-12-05', 'max_marks' => 50]);
        $test->marks()->create(['student_id' => $a->id, 'marks_obtained' => 45]);
        $test->marks()->create(['student_id' => $b->id, 'marks_obtained' => 40]);
        $test->marks()->create(['student_id' => $c->id, 'marks_obtained' => 40]);

        $ranked = app(ResultService::class)->ranked($test);
        $ranks = collect($ranked)->map(fn ($r) => $r['rank'])->values()->all();
        $this->assertSame([1, 2, 2], $ranks);
        $this->assertNotNull($ranked[$test->marks()->first()->id]['link'] ?? array_values($ranked)[0]['link']);
    }

    public function test_csv_import_all_or_nothing(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000030', 'password' => 'secret-pass-1']);
        $csv = "Asha\t9822012345\t9th\t10th Morning\nBadRowOnlyOneField\n";
        $resp = $this->actingAs($owner)->post(route('coaching.students.import.store'), ['rows' => $csv]);
        $resp->assertSessionHas('import_errors');
        $this->assertSame(0, Student::count());

        $good = "Asha\t9822012345\t9th\t10th Morning\nRavi\t9822012345\t8th\t10th Morning\n";
        $this->actingAs($owner)->post(route('coaching.students.import.store'), ['rows' => $good])
            ->assertRedirect(route('coaching.students.index'));
        $this->assertSame(2, Student::count());
        $this->assertSame(1, Party::where('phone', '919822012345')->count() + Party::where('phone', '9822012345')->count());
    }

    public function test_wrong_type_404_and_pages_render(): void
    {
        $this->student('Kid', '2026-11-01');
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000000031', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('coaching.batches.index'))->assertOk();
        $this->actingAs($owner)->get(route('coaching.students.index'))->assertOk();
        $this->actingAs($owner)->get(route('coaching.billing.index'))->assertOk();
        $this->actingAs($owner)->get(route('coaching.attendance.index'))->assertOk();
        $this->actingAs($owner)->get(route('coaching.tests.index'))->assertOk();
        $this->actingAs($owner)->get(route('coaching.enquiries.index'))->assertOk();

        $other = Tenant::create(['name' => 'Shop', 'slug' => 'shop-c', 'business_type' => 'retail']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000032', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('coaching.batches.index'))->assertNotFound();
    }

    public function test_cross_tenant_student_404(): void
    {
        $s = $this->student('Kid', '2026-11-01');
        $other = Tenant::create(['name' => 'Other Classes', 'slug' => 'other-classes', 'business_type' => 'coaching']);
        $user = User::create(['tenant_id' => $other->id, 'name' => 'Owner', 'phone' => '919000000033', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->get(route('coaching.students.show', $s))->assertNotFound();
    }
}
