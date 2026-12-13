<?php

namespace App\Coaching\Services;

use App\Coaching\Models\Batch;
use App\Coaching\Models\Enrollment;
use App\Coaching\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RolloverService
{
    /** End any active enrollments the day before $joinedOn and enroll in the new batch. */
    public function readmit(Student $student, Batch $newBatch, string $joinedOn, bool $carryDiscount = true): Enrollment
    {
        return DB::transaction(function () use ($student, $newBatch, $joinedOn, $carryDiscount) {
            $joined = Carbon::parse($joinedOn);
            $dayBefore = $joined->copy()->subDay()->toDateString();

            $active = Enrollment::where('student_id', $student->id)->whereNull('ended_on')->lockForUpdate()->get();
            $discount = 0;
            foreach ($active as $enrollment) {
                if ($carryDiscount) {
                    $discount = max($discount, (int) $enrollment->discount_paise);
                }
                if ($enrollment->batch_id === $newBatch->id) {
                    throw new InvalidArgumentException(__('coaching.already_in_batch'));
                }
                $enrollment->update(['ended_on' => $dayBefore]);
            }

            return Enrollment::create([
                'student_id' => $student->id,
                'batch_id' => $newBatch->id,
                'joined_on' => $joined->toDateString(),
                'discount_paise' => $discount,
            ]);
        });
    }
}
