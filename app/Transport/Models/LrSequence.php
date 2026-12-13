<?php

namespace App\Transport\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LrSequence extends Model
{
    use BelongsToTenant;

    protected $table = 'transport_lr_sequences';

    public $timestamps = false;

    protected $fillable = ['fy', 'last'];

    protected function casts(): array
    {
        return ['last' => 'integer'];
    }
}
