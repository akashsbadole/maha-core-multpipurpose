<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Crew extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'photo_crew';

    protected $fillable = ['name', 'phone', 'role_note'];

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => $v ? Phone::normalize($v) : null);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'crew_id');
    }
}
