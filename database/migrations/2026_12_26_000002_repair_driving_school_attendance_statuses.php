<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $validAttendanceStatuses = ['attended', 'absent', 'no_show'];

        // Earlier demo data used the attendance value "attended" as a lesson
        // status. Normalise it to the valid lesson lifecycle status.
        DB::table('driving_lessons')
            ->where('status', 'attended')
            ->update(['status' => 'completed', 'updated_at' => now()]);

        // Remove attendance rows with invalid statuses (e.g. "scheduled").
        DB::table('driving_lesson_attendances')
            ->whereNotIn('status', $validAttendanceStatuses)
            ->delete();

        // A scheduled lesson cannot have recorded attendance. If a valid row
        // remains, the lesson was actually delivered.
        $scheduledLessonIds = DB::table('driving_lessons')
            ->where('status', 'scheduled')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('driving_lesson_attendances')
                    ->whereColumn('driving_lesson_attendances.lesson_id', 'driving_lessons.id');
            })
            ->pluck('id');

        if ($scheduledLessonIds->isNotEmpty()) {
            DB::table('driving_lessons')
                ->whereIn('id', $scheduledLessonIds)
                ->update(['status' => 'completed', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Data repair only; no reversible schema change.
    }
};
