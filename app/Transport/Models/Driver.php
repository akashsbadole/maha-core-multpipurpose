<?php

namespace App\Transport\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'transport_drivers';

    protected $fillable = ['name', 'phone', 'licence_no'];

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'driver_id');
    }
}
