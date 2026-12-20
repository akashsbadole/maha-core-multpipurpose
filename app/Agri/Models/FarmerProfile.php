<?php

namespace App\Agri\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmerProfile extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'agri_profiles';

    protected $fillable = [
        'party_id', 'village', 'taluka', 'acres', 'crops', 'guarantor_name', 'guarantor_phone',
    ];

    protected function guarantorPhone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
