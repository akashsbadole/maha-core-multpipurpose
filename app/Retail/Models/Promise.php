<?php

namespace App\Retail\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** "Customer promised to pay on this date" — the core of udhari follow-up. */
class Promise extends Model
{
    use BelongsToTenant;

    protected $fillable = ['party_id', 'promised_on', 'note'];

    protected function casts(): array
    {
        return ['promised_on' => 'date'];
    }
}
