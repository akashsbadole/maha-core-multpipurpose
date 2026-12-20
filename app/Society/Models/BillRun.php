<?php

namespace App\Society\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class BillRun extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['period', 'created_count', 'skipped_count', 'total_paise'];
}
