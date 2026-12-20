<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_teachers';

    public const PAY_TYPES = ['salary', 'per_lecture'];

    protected $fillable = ['name', 'phone', 'pay_type', 'pay_paise'];

    protected function casts(): array
    {
        return ['pay_paise' => 'integer'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class, 'teacher_id');
    }

    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class, 'teacher_id');
    }

    public function isPerLecture(): bool
    {
        return $this->pay_type === 'per_lecture';
    }

    /** Total earned from recorded lectures at the per-lecture rate (0 for salary teachers). */
    public function perLectureTotalPaise(): int
    {
        if (! $this->isPerLecture()) {
            return 0;
        }

        return $this->lectures()->count() * $this->pay_paise;
    }
}
