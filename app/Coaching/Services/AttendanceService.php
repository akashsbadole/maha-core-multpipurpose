<?php

namespace App\Coaching\Services;

use App\Coaching\Models\Attendance;
use App\Coaching\Models\Student;
use App\Support\WhatsAppLink;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /** @param array<int,bool> $presentByStudent */
    public function mark(int $batchId, string $date, array $presentByStudent): void
    {
        DB::transaction(function () use ($batchId, $date, $presentByStudent) {
            foreach ($presentByStudent as $studentId => $present) {
                Attendance::updateOrCreate(
                    ['student_id' => (int) $studentId, 'on_date' => $date],
                    ['batch_id' => $batchId, 'present' => (bool) $present],
                );
            }
        });
    }

    /** Absent today (or $date) with a one-tap Marathi WhatsApp link to the guardian. */
    public function absentWithLinks(string $date): array
    {
        $rows = Attendance::whereDate('on_date', $date)->where('present', false)
            ->with(['student.party'])->orderBy('id')->get();

        return $rows->map(function (Attendance $a) {
            $guardian = $a->student?->party;

            return [
                'attendance' => $a,
                'student' => $a->student,
                'guardian' => $guardian,
                'link' => $guardian ? WhatsAppLink::to($guardian->phone, __('coaching.absent_msg', [
                    'name' => $a->student?->name ?? '',
                    'guardian' => $guardian->name,
                    'date' => $a->on_date->format('d/m/Y'),
                ], 'mr')) : null,
            ];
        })->values()->all();
    }

    /**
     * Students below 75% attendance in a period 'Y-m': present ÷ sessions
     * recorded for their batch that month.
     *
     * @return array<int, array{student:Student, pct:float, present:int, sessions:int}>
     */
    public function lowAttendance(string $period, float $threshold = 75.0): array
    {
        $start = $period . '-01';
        $end = date('Y-m-t', strtotime($start));

        $sessionsByBatch = Attendance::whereBetween('on_date', [$start, $end])
            ->selectRaw('batch_id, count(distinct on_date) as c')
            ->groupBy('batch_id')->pluck('c', 'batch_id');

        $out = [];
        $present = Attendance::whereBetween('on_date', [$start, $end])->where('present', true)
            ->groupBy('student_id')->selectRaw('student_id, count(*) as c')->pluck('c', 'student_id');

        $enrolledStudentIds = \App\Coaching\Models\Enrollment::activeForPeriod($period)
            ->with('student')->get()->groupBy('student_id');

        foreach ($enrolledStudentIds as $studentId => $enrollments) {
            $batchId = (int) $enrollments->first()->batch_id;
            $sessions = (int) ($sessionsByBatch[$batchId] ?? 0);
            if ($sessions <= 0) {
                continue;
            }
            $presentCount = (int) ($present[$studentId] ?? 0);
            $pct = $presentCount * 100.0 / $sessions;
            if ($pct < $threshold) {
                $out[] = [
                    'student' => $enrollments->first()->student,
                    'pct' => round($pct, 1),
                    'present' => $presentCount,
                    'sessions' => $sessions,
                ];
            }
        }

        usort($out, fn ($a, $b) => $a['pct'] <=> $b['pct']);

        return $out;
    }
}
