<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_staff';

    protected $fillable = ['name', 'phone', 'commission_pct', 'working_hours'];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalonLine::class, 'staff_id');
    }
}
