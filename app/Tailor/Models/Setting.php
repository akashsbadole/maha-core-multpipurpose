<?php

namespace App\Tailor\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'tailor_settings';

    protected $fillable = ['daily_capacity'];

    protected function casts(): array
    {
        return ['daily_capacity' => 'integer'];
    }

    /** The tenant's singleton settings row (created with the default capacity on first use). */
    public static function singleton(): static
    {
        return static::query()->first() ?? static::create(['daily_capacity' => 10]);
    }
}
