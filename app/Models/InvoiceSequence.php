<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InvoiceSequence extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['fy', 'last'];
}
