<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_enrollments';

    protected $fillable = ['student_id', 'batch_id', 'joined_on', 'ended_on', 'discount_paise', 'fee_due_day'];

    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
            'ended_on' => 'date',
            'discount_paise' => 'integer',
            'fee_due_day' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    /** Enrolments overlapping a single day (active on that date). */
    public function scopeActiveOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('joined_on', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $date));
    }

    /** Enrolments overlapping a month period 'Y-m'. */
    public function scopeActiveForPeriod(Builder $query, string $period): Builder
    {
        $start = $period . '-01';
        $end = date('Y-m-t', strtotime($start));

        return $query->whereDate('joined_on', '<=', $end)
            ->where(fn (Builder $q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $start));
    }
}
