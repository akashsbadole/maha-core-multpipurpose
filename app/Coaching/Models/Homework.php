<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Homework extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_homework';

    protected $fillable = ['batch_id', 'title', 'description', 'due_on'];

    protected function casts(): array
    {
        return ['due_on' => 'date'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }
}
