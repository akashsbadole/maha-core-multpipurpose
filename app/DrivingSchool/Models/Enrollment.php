<?php

namespace App\DrivingSchool\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'driving_enrollments';

    protected $fillable = ['student_id', 'course_id', 'invoice_id', 'enrollment_key', 'enrolled_on', 'ends_on', 'included_lessons', 'status'];

    protected function casts(): array
    {
        return [
            'enrolled_on' => 'date',
            'ends_on' => 'date',
            'included_lessons' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'enrollment_id');
    }

    public function attendedLessonCount(): int
    {
        return (int) $this->lessons()
            ->whereHas('attendance', fn ($query) => $query->where('status', LessonAttendance::STATUS_ATTENDED))
            ->count();
    }

    public function remainingLessons(): int
    {
        return max(0, $this->included_lessons - $this->attendedLessonCount());
    }
}
