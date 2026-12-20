<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_students';

    protected $fillable = ['party_id', 'name', 'phone', 'birth_date', 'class_name'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    /** The guardian who is billed for this student. */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    public function testMarks(): HasMany
    {
        return $this->hasMany(TestMark::class, 'student_id');
    }
}
