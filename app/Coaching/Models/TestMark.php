<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestMark extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_test_marks';

    protected $fillable = ['test_id', 'student_id', 'marks_obtained'];

    protected function casts(): array
    {
        return ['marks_obtained' => 'float'];
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class, 'test_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
