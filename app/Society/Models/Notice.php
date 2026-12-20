<?php

namespace App\Society\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['title', 'body', 'posted_on', 'pinned'];

    protected function casts(): array
    {
        return ['posted_on' => 'date', 'pinned' => 'boolean'];
    }
}
