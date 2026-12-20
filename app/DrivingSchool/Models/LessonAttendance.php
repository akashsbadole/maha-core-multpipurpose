<?php

namespace App\DrivingSchool\Models;

use App\Support\Auditable;
use App\Models\User;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonAttendance extends Model
{
    use Auditable, BelongsToTenant;

    public const STATUS_ATTENDED = 'attended';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_NO_SHOW = 'no_show';
    public const STATUSES = [self::STATUS_ATTENDED, self::STATUS_ABSENT, self::STATUS_NO_SHOW];

    protected $table = 'driving_lesson_attendances';

    protected $fillable = ['lesson_id', 'status', 'marked_by_user_id', 'marked_at'];

    protected function casts(): array
    {
        return ['marked_at' => 'datetime'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by_user_id');
    }
}
