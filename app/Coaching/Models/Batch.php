<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_batches';

    protected $fillable = ['name', 'fee_paise', 'timing', 'teacher_id', 'gst_rate'];

    protected function casts(): array
    {
        return ['fee_paise' => 'integer'];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'batch_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class, 'batch_id');
    }

    public function tests(): HasMany
    {
        return $this->hasMany(Test::class, 'batch_id');
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class, 'batch_id');
    }
}
