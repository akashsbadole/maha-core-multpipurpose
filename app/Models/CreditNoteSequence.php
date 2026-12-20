<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CreditNoteSequence extends Model
{
    use Auditable, BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['fy', 'last'];
}
