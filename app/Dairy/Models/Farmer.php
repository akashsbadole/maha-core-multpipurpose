<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Farmer extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_farmers';

    protected $fillable = ['party_id', 'code', 'village'];

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
