<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_attendance';

    protected $fillable = ['student_id', 'batch_id', 'on_date', 'present'];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'present' => 'boolean'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
}
