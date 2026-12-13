<?php

namespace App\Coaching\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Coaching\Models\Student;

class ProgressService
{
    /** Report-card data for one student: fee position, attendance, test average. */
    public function report(Student $student): array
    {
        $guardian = $student->party;
        $billed = (int) Invoice::where('party_id', $guardian->id)
            ->where('status', '<>', Invoice::STATUS_VOID)->sum('total_paise');
        $paid = (int) Payment::where('party_id', $guardian->id)->sum('amount_paise');

        $attendance = $student->attendance()->get();
        $sessions = $attendance->count();
        $present = $attendance->where('present', true)->count();

        $marks = $student->testMarks()->with('test')->orderBy('id')->get();
        $percentages = $marks->map(function ($m) {
            return (float) $m->test->max_marks > 0
                ? round((float) $m->marks_obtained * 100 / (float) $m->test->max_marks, 1)
                : 0.0;
        });

        return [
            'student' => $student->loadMissing(['party', 'enrollments.batch']),
            'guardian' => $guardian,
            'billed_paise' => $billed,
            'paid_paise' => $paid,
            'attendance_pct' => $sessions > 0 ? round($present * 100.0 / $sessions, 1) : null,
            'sessions' => $sessions,
            'marks' => $marks,
            'average_pct' => $percentages->isNotEmpty() ? round($percentages->avg(), 1) : null,
        ];
    }
}
