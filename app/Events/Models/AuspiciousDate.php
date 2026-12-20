<?php

namespace App\Events\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AuspiciousDate extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'events_auspicious_dates';

    protected $fillable = ['on_date', 'label'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }
}
