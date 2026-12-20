<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_notices';

    protected $fillable = ['batch_id', 'title', 'body', 'on_date'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
}
