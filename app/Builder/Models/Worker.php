<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_workers';

    protected $fillable = ['name', 'phone', 'default_rate_paise'];

    protected function casts(): array
    {
        return ['default_rate_paise' => 'integer'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class, 'worker_id');
    }
}
