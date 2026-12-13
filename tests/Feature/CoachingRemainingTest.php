<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Tenant;
use App\Models\User;
use App\Coaching\Models\Batch;
use App\Coaching\Models\Enrollment;
use App\Coaching\Models\Student;
use App\Coaching\Models\Test;
use App\Coaching\Services\AttendanceService;
use App\Coaching\Services\ProgressService;
use App\Coaching\Services\RolloverService;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachingRemainingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Party $guardian;
    private Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Classes', 'slug' => 'classes-r', 'business_type' => 'coaching']);
        app(TenantContext::class)->set($this->tenant);
        $this->guardian = Party::create(['name' => 'Parent', 'phone' => '9822012345']);
        $this->batch = Batch::create(['name' => '9th Morning', 'fee_paise' => 100000, 'gst_rate' => 0]);
    }

    private function student(): Student
    {
        $s = Student::create(['party_id' => $this->guardian->id, 'name' => 'Kid']);
        Enrollment::create([
            'student_id' => $s->id, 'batch_id' => $this->batch->id,
            'joined_on' => '2026-06-01', 'discount_paise' => 10000,
        ]);

        return $s;
    }

    public function test_report_card_data(): void
    {
        $s = $this->student();
        $other = $this->student();
        app(AttendanceService::class)->mark($this->batch->id, '2026-12-01', [$s->id => true, $other->id => false]);
        $test = Test::create(['batch_id' => $this->batch->id, 'name' => 'Unit', 'on_date' => '2026-12-02', 'max_marks' => 50]);
        $test->marks()->create(['student_id' => $s->id, 'marks_obtained' => 40]);

        $report = app(ProgressService::class)->report($s);
        $this->assertSame(100.0, $report['attendance_pct']);
        $this->assertSame(80.0, $report['average_pct']);
    }

    public function test_re_admission_ends_old_and_carries_discount(): void
    {
        $s = $this->student();
        $next = Batch::create(['name' => '10th Morning', 'fee_paise' => 120000, 'gst_rate' => 0]);
        $enrollment = app(RolloverService::class)->readmit($s, $next, '2027-06-01');
        $this->assertSame($next->id, $enrollment->batch_id);
        $this->assertSame(10000, $enrollment->discount_paise);
        $old = Enrollment::where('student_id', $s->id)->where('batch_id', $this->batch->id)->first();
        $this->assertSame('2027-05-31', $old->ended_on->toDateString());
    }

    public function test_notices_and_homework_pages(): void
    {
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001200', 'password' => 'secret-pass-1']);
        $this->actingAs($owner)->get(route('coaching.notices.index'))->assertOk();
        $this->actingAs($owner)->post(route('coaching.notices.store'), [
            'batch_id' => $this->batch->id, 'title' => 'Holiday', 'body' => 'No class tomorrow', 'on_date' => '2026-12-20',
        ])->assertRedirect();
        $this->actingAs($owner)->post(route('coaching.homework.store'), [
            'batch_id' => $this->batch->id, 'title' => 'Algebra Ex 4', 'due_on' => '2026-12-22',
        ])->assertRedirect();
        $this->assertSame(1, \App\Coaching\Models\Notice::count());
        $this->assertSame(1, \App\Coaching\Models\Homework::count());
    }

    public function test_report_and_certificate_pdf_routes_respond(): void
    {
        $s = $this->student();
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'phone' => '919000001201', 'password' => 'secret-pass-1']);
        $r1 = $this->actingAs($owner)->get(route('coaching.students.report', $s));
        $this->assertContains($r1->status(), [200, 503]);
        $r2 = $this->actingAs($owner)->post(route('coaching.students.certificate', $s), ['line1' => 'Best Student']);
        $this->assertContains($r2->status(), [200, 503]);
    }
}
