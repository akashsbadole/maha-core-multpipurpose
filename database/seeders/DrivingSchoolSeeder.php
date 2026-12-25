<?php

namespace Database\Seeders;

use App\Tenancy\TenantContext;
use Database\Seeders\Concerns\DemoSeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Driving courses, students, enrollments, instructors, vehicles, lessons, attendances and milestones. */
class DrivingSchoolSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = app(TenantContext::class)->get() ?? throw new \RuntimeException('No active tenant for driving school seeding.');
        $support = app(DemoSeederSupport::class);

        $courses = [];
        $courseDefs = [];
        foreach ([
            ['name' => 'ईएमएस पैकेज', 'lessons' => 20, 'validity' => 180, 'price' => 1500000, 'gst' => 18, 'sac' => '9984'],
            ['name' => 'न्यून पैकेज', 'lessons' => 10, 'validity' => 90, 'price' => 800000, 'gst' => 18, 'sac' => '9984'],
            ['name' => 'महिला ड्राइविंग', 'lessons' => 15, 'validity' => 120, 'price' => 1200000, 'gst' => 18, 'sac' => '9984'],
        ] as $i => $def) {
            $courseDefs[] = $def;
            $courses[] = $support->row('driving_courses', [
                'tenant_id' => $tenant->id,
                'name' => $def['name'],
                'included_lessons' => $def['lessons'],
                'validity_days' => $def['validity'],
                'price_paise' => $def['price'],
                'gst_rate' => $def['gst'],
                'sac_code' => $def['sac'],
                'active' => true,
            ], 'driving_course', "driving-course-{$i}");
        }

        $students = [];
        $studentParties = [];
        for ($i = 1; $i <= 8; $i++) {
            $party = $support->party("ड्राइविंग विद्यार्थी $i", [
                'address' => "Flat $i, Demo Driving Nagar, Pune - 411001",
                'phone' => '9880080'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
            $studentParties[] = $party->id;
            $students[] = $support->row('driving_students', [
                'tenant_id' => $tenant->id,
                'party_id' => $party->id,
                'registered_on' => today()->subDays(60 + $i * 5)->toDateString(),
            ], 'driving_student', "driving-student-{$i}");
        }

        $instructors = [];
        foreach (['अ. ड्राइवर ट्रेनर', 'प. स्टाफ'] as $i => $name) {
            $instructors[] = $support->row('driving_instructors', [
                'tenant_id' => $tenant->id,
                'user_id' => $i === 0 ? $support->ownerUser($tenant)->id : $support->staffUser($tenant)->id,
                'name' => $name,
                'phone' => '9880090'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'active' => true,
            ], 'driving_instructor', "driving-instructor-{$i}");
        }

        $vehicles = [];
        foreach (['MH 05 DA 1111', 'MH 05 DA 2222'] as $i => $registration) {
            $vehicles[] = $support->row('driving_vehicles', [
                'tenant_id' => $tenant->id,
                'registration_number' => $registration,
                'description' => 'Demo driving vehicle',
                'active' => true,
            ], 'driving_vehicle', "driving-vehicle-{$i}");
        }

        $enrollmentIds = [];
        foreach ([0, 1, 2, 3, 4, 5] as $i) {
            $student = $students[$i % count($students)];
            $course = $courses[$i % count($courses)];
            $courseDef = $courseDefs[$i % count($courseDefs)];
            $invoice = $support->invoice(\App\Models\Party::find($studentParties[$i]), [
                ['description' => 'Driving course package', 'qty' => 1, 'rate' => (string) $courseDef['price'], 'gst_rate' => (string) $courseDef['gst'], 'hsn_sac_code' => $courseDef['sac']],
            ], [
                'issue_date' => today()->subDays(40 + $i * 5)->toDateString(),
                'due_date' => today()->addDays(20)->toDateString(),
                'notes' => 'Demo driving enrollment invoice',
            ], "driving-enrollment-invoice-{$i}");

            $enrollmentIds[] = $support->row('driving_enrollments', [
                'tenant_id' => $tenant->id,
                'student_id' => $student,
                'course_id' => $course,
                'invoice_id' => $invoice->id,
                'enrollment_key' => 'DRV-'.str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT),
                'enrolled_on' => today()->subDays(40 + $i * 5)->toDateString(),
                'ends_on' => today()->addDays(90)->toDateString(),
                'included_lessons' => $courseDef['lessons'],
                'status' => $i === 5 ? 'completed' : 'active',
            ], 'driving_enrollment', "driving-enrollment-{$i}");
        }

        $lessonDefs = [
            ['enrollment' => 0, 'instructor' => 0, 'vehicle' => 0, 'offset' => -15, 'hour' => 10, 'status' => 'completed'],
            ['enrollment' => 1, 'instructor' => 0, 'vehicle' => 1, 'offset' => -12, 'hour' => 14, 'status' => 'completed'],
            ['enrollment' => 2, 'instructor' => 1, 'vehicle' => 0, 'offset' => -9, 'hour' => 11, 'status' => 'completed'],
            ['enrollment' => 3, 'instructor' => 1, 'vehicle' => 1, 'offset' => -6, 'hour' => 16, 'status' => 'completed'],
            ['enrollment' => 4, 'instructor' => 0, 'vehicle' => 0, 'offset' => -3, 'hour' => 9, 'status' => 'completed'],
            ['enrollment' => 5, 'instructor' => 1, 'vehicle' => 1, 'offset' => 2, 'hour' => 13, 'status' => 'scheduled'],
        ];

        $lessonIds = [];
        foreach ($lessonDefs as $i => $def) {
            $starts = today()->addDays($def['offset'])->setTime($def['hour'], 0, 0);
            $ends = $starts->copy()->addHour();

            $lessonId = $support->row('driving_lessons', [
                'tenant_id' => $tenant->id,
                'enrollment_id' => $enrollmentIds[$def['enrollment']],
                'instructor_id' => $instructors[$def['instructor']],
                'vehicle_id' => $vehicles[$def['vehicle']],
                'starts_at' => $starts->toDateTimeString(),
                'ends_at' => $ends->toDateTimeString(),
                'status' => $def['status'],
                'notes' => 'Demo driving lesson',
            ], 'driving_lesson', "driving-lesson-{$i}");
            $lessonIds[] = $lessonId;

            if ($def['status'] === 'completed') {
                $support->row('driving_lesson_attendances', [
                    'tenant_id' => $tenant->id,
                    'lesson_id' => $lessonId,
                    'status' => $i === 3 ? 'absent' : 'attended',
                    'marked_by_user_id' => $support->staffUser($tenant)->id,
                    'marked_at' => $starts->toDateTimeString(),
                ], 'driving_attendance', "driving-attendance-{$i}");
            }
        }

        foreach ([0, 1, 2] as $i) {
            $support->row('driving_license_milestones', [
                'tenant_id' => $tenant->id,
                'student_id' => $students[$i],
                'kind' => ['learner', 'permanent'][$i % 2],
                'status' => $i === 0 ? 'completed' : 'not_started',
                'target_on' => today()->addDays(30 + $i * 20)->toDateString(),
                'completed_on' => $i === 0 ? today()->subDays(10)->toDateString() : null,
                'reference' => $i === 0 ? 'LLR-DEMO-001' : null,
            ], 'driving_milestone', "driving-milestone-{$i}");
        }
    }
}