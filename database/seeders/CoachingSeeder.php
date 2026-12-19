<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Coaching teachers, batches, enrollments, bills, attendance, tests and enquiries. */
class CoachingSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for coaching seeding.');
        $support = app(DemoSeederSupport::class);

        $teachers = [];
        foreach (['के. रावत', 'स. जाधव', 'प. भोसले', 'म. पाटील', 'अ. देशमुख'] as $i => $name) {
            $teachers[] = $support->row('coaching_teachers', [
                'tenant_id' => $tenant->id,
                'name' => $name,
                'phone' => '9840000'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'pay_type' => $i % 3 === 0 ? 'per_lecture' : 'salary',
                'pay_paise' => $i % 3 === 0 ? 80000 : 450000,
            ], 'coaching_teacher', "coaching-teacher-{$i}");
        }

        $batchDefs = [
            ['name' => '१०वी साइंस (बी)', 'fee' => 180000, 'gst' => 18, 'teacher' => 0, 'timing' => 'सोम-शन 17:00'],
            ['name' => '१२वी गणित (ई)', 'fee' => 220000, 'gst' => 18, 'teacher' => 1, 'timing' => 'मंगल-गुरुवार 18:00'],
            ['name' => 'बैंकिंग परीक्षा (ए)', 'fee' => 260000, 'gst' => 18, 'teacher' => 2, 'timing' => 'सोम-मंगल-बुध 18:30'],
            ['name' => 'कंप्यूटर (ए)', 'fee' => 150000, 'gst' => 18, 'teacher' => 3, 'timing' => 'शनिवार 10:00'],
            ['name' => 'आंग्लभाषा (बी)', 'fee' => 120000, 'gst' => 18, 'teacher' => 4, 'timing' => 'मंगल-शुक्रवार 17:30'],
            ['name' => '१०वी सामान्य (ए)', 'fee' => 90000, 'gst' => 18, 'teacher' => 0, 'timing' => 'सूर्योदय 06:30'],
        ];

        $batches = [];
        foreach ($batchDefs as $i => $def) {
            $batches[] = $support->row('coaching_batches', [
                'tenant_id' => $tenant->id,
                'name' => $def['name'],
                'fee_paise' => $def['fee'],
                'timing' => $def['timing'],
                'teacher_id' => $teachers[$def['teacher']],
                'gst_rate' => $def['gst'],
            ], 'coaching_batch', "coaching-batch-{$i}");
        }

        $guardianNames = [];
        $guardians = [];
        for ($i = 1; $i <= 10; $i++) {
            $guardianNames[] = "कोचिंग गार्डियन $i";
            $guardians[] = $support->party("कोचिंग गार्डियन $i", [
                'address' => "House $i, Demo Coaching Colony, Pune - 411001",
                'phone' => '9840010'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        $students = [];
        for ($i = 1; $i <= 18; $i++) {
            $students[] = $support->row('coaching_students', [
                'tenant_id' => $tenant->id,
                'party_id' => $guardians[($i - 1) % 10]->id,
                'name' => "विद्यार्थी $i",
                'phone' => '9840020'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'birth_date' => today()->subYears(14 + ($i % 6))->toDateString(),
                'class_name' => ['१०वी', '१२वी', 'कंप्यूटर'][($i - 1) % 3],
            ], 'coaching_student', "coaching-student-{$i}");
        }

        $enrollments = [];
        $batchCount = count($batches);
        for ($i = 0; $i < 26; $i++) {
            $batch = $batches[$i % $batchCount];
            $student = $students[$i % count($students)];
            $enrollments[] = $support->row('coaching_enrollments', [
                'tenant_id' => $tenant->id,
                'student_id' => $student,
                'batch_id' => $batch,
                'joined_on' => today()->subDays(30 + ($i * 7) % 240)->toDateString(),
                'ended_on' => $i % 11 === 0 ? today()->subDays(20)->toDateString() : null,
                'discount_paise' => $i % 9 === 0 ? 20000 : 0,
                'fee_due_day' => 5 + ($i % 2),
            ], 'coaching_enrollment', "coaching-enrollment-{$i}");
        }

        // Monthly guardian bills: one invoice per guardian/period, with batch fees and discounts.
        foreach ([today()->subMonths(1)->format('Y-m'), today()->format('Y-m')] as $period) {
            $periodStart = $period.'-01';
            $periodEnd = today()->parse($period.'-01')->addMonthsNoOverflow()->subDay()->toDateString();

            $byGuardian = [];
            foreach ($enrollments as $enrollmentId) {
                $enrollment = DB::table('coaching_enrollments')->where('id', $enrollmentId)->first();
                if ($enrollment === null) {
                    continue;
                }
                $joined = $enrollment->joined_on;
                $ended = $enrollment->ended_on;
                if ($joined > $periodEnd || ($ended !== null && $ended < $periodStart)) {
                    continue;
                }

                $batch = DB::table('coaching_batches')->where('id', $enrollment->batch_id)->first();
                $student = DB::table('coaching_students')->where('id', $enrollment->student_id)->first();
                if ($batch === null || $student === null) {
                    continue;
                }

                $byGuardian[$student->party_id][] = ['batch' => $batch, 'discount' => (int) $enrollment->discount_paise];
            }

            $invoiceIndex = 0;
            foreach ($byGuardian as $partyId => $lines) {
                $party = \App\Models\Party::find($partyId);
                if ($party === null) {
                    continue;
                }

                $invoiceLines = [];
                foreach ($lines as $line) {
                    $amount = max(0, (int) $line['batch']->fee_paise - $line['discount']);
                    if ($amount <= 0) {
                        continue;
                    }
                    $invoiceLines[] = [
                        'description' => $line['batch']->name.' — '.$period,
                        'qty' => 1,
                        'rate' => (string) $amount,
                        'gst_rate' => (string) $line['batch']->gst_rate,
                        'hsn_sac_code' => '9999',
                    ];
                }

                if ($invoiceLines === []) {
                    continue;
                }

                $invoice = $support->invoice($party, $invoiceLines, [
                    'issue_date' => $periodStart,
                    'due_date' => today()->addDays(10)->toDateString(),
                    'notes' => 'Demo coaching fee '.$period,
                ], "coaching-bill-{$period}-{$partyId}");

                $support->row('coaching_bills', [
                    'tenant_id' => $tenant->id,
                    'party_id' => $partyId,
                    'period' => $period,
                    'invoice_id' => $invoice->id,
                ], 'coaching_bill', "coaching-bill-row-{$period}-{$partyId}");

                if ($invoiceIndex % 3 === 0) {
                    $support->payment($party, (int) $invoice->total_paise, [
                        'method' => 'bank',
                        'paid_on' => $periodStart,
                        'reference' => "DEMO-COACH-{$period}",
                    ], "coaching-bill-payment-{$period}-{$partyId}", $invoice->id);
                }
                $invoiceIndex++;
            }
        }

        // Attendance: every enrolled student on the last 12 days, with absences.
        $attendanceIndex = 0;
        foreach ($enrollments as $enrollmentId) {
            $enrollment = DB::table('coaching_enrollments')->where('id', $enrollmentId)->first();
            if ($enrollment === null) {
                continue;
            }

            for ($d = 1; $d <= 12; $d++) {
                $date = today()->subDays($d)->toDateString();
                if ($date < $enrollment->joined_on) {
                    continue;
                }
                if (DB::table('coaching_attendance')->where('tenant_id', $tenant->id)
                    ->where('student_id', $enrollment->student_id)
                    ->where('on_date', $date)->exists()) {
                    continue;
                }

                $support->row('coaching_attendance', [
                    'tenant_id' => $tenant->id,
                    'student_id' => $enrollment->student_id,
                    'batch_id' => $enrollment->batch_id,
                    'on_date' => $date,
                    'present' => ! ($d % 7 === 0),
                ], 'coaching_attendance', "coaching-attendance-{$enrollmentId}-{$d}");

                $attendanceIndex++;
            }
        }

        // Tests and marks for a few batches.
        $testIndexes = 0;
        foreach (array_slice($batches, 0, 3) as $batchId) {
            $testId = $support->row('coaching_tests', [
                'tenant_id' => $tenant->id,
                'batch_id' => $batchId,
                'name' => 'आधिकारिक परीक्षा '.($testIndexes + 1),
                'on_date' => today()->subDays(20 + $testIndexes * 5)->toDateString(),
                'max_marks' => 100,
            ], 'coaching_test', "coaching-test-{$testIndexes}");
            $testIndexes++;

            $markedStudents = [];
            foreach (DB::table('coaching_enrollments')->where('batch_id', $batchId)->orderBy('id')->limit(12)->get() as $enrollment) {
                if (isset($markedStudents[$enrollment->student_id])) {
                    continue;
                }
                $markedStudents[$enrollment->student_id] = true;

                $support->row('coaching_test_marks', [
                    'tenant_id' => $tenant->id,
                    'test_id' => $testId,
                    'student_id' => $enrollment->student_id,
                    'marks_obtained' => 45 + (($testIndexes + (int) $enrollment->student_id) % 55),
                ], 'coaching_test_mark', "coaching-mark-{$testIndexes}-{$enrollment->student_id}");
            }
        }

        // Lectures: one per teacher/batch/date, avoiding teacher double-booking.
        $lectureIndex = 0;
        foreach (array_slice($batches, 0, 6) as $batchId) {
            $batch = DB::table('coaching_batches')->where('id', $batchId)->first();
            if ($batch === null) {
                continue;
            }
            $support->row('coaching_lectures', [
                'tenant_id' => $tenant->id,
                'teacher_id' => $batch->teacher_id,
                'batch_id' => $batchId,
                'on_date' => today()->subDays(1 + ($lectureIndex % 10))->toDateString(),
            ], 'coaching_lecture', "coaching-lecture-{$lectureIndex}");
            $lectureIndex++;
        }

        $enquiries = [
            ['name' => 'नया पूछताछ', 'phone' => '9840030001', 'class' => '१०वी', 'source' => 'Google', 'status' => 'new', 'follow' => today()->addDays(1)],
            ['name' => 'फॉलो-अप', 'phone' => '9840030002', 'class' => '१२वी', 'source' => 'Walk-in', 'status' => 'contacted', 'follow' => today()->subDays(2)],
            ['name' => 'साइट विज़िट', 'phone' => '9840030003', 'class' => 'कंप्यूटर', 'source' => 'Referral', 'status' => 'visit_scheduled', 'follow' => today()->addDays(3)],
            ['name' => 'विज़िट हुआ', 'phone' => '9840030004', 'class' => '१०वी', 'source' => 'Instagram', 'status' => 'visited', 'follow' => today()->addDays(5)],
            ['name' => 'बातचीत', 'phone' => '9840030005', 'class' => 'बैंकिंग', 'source' => 'Walk-in', 'status' => 'negotiation', 'follow' => today()->subDays(1)],
            ['name' => 'लॉस', 'phone' => '9840030006', 'class' => '१२वी', 'source' => 'Google', 'status' => 'lost', 'follow' => null],
        ];

        foreach ($enquiries as $i => $enquiry) {
            $support->row('coaching_enquiries', [
                'tenant_id' => $tenant->id,
                'name' => $enquiry['name'],
                'phone' => $enquiry['phone'],
                'class_name' => $enquiry['class'],
                'source' => $enquiry['source'],
                'status' => $enquiry['status'],
                'follow_up_on' => $enquiry['follow']?->toDateString(),
                'notes' => 'Demo coaching enquiry.',
            ], 'coaching_enquiry', "coaching-enquiry-{$i}");
        }

        $support->row('coaching_notices', [
            'tenant_id' => $tenant->id,
            'batch_id' => $batches[0],
            'title' => 'पढ़ाई का समय बदला जाएगा',
            'body' => 'अगले महीने से बैच का समय 17:30 पर होगा.',
            'on_date' => today()->subDays(2)->toDateString(),
        ], 'coaching_notice', 'coaching-notice-1');

        $support->row('coaching_homework', [
            'tenant_id' => $tenant->id,
            'batch_id' => $batches[1],
            'title' => 'गणित का असाइनमेंट',
            'description' => 'अध्याय 5 के प्रश्न 1 से 20.',
            'due_on' => today()->addDays(3)->toDateString(),
        ], 'coaching_homework', 'coaching-homework-1');
    }
}