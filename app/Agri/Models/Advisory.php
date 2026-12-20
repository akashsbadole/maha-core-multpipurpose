<?php

namespace App\Agri\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Advisory extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'agri_advisories';

    protected $fillable = ['title', 'body', 'on_date', 'village'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }
}
