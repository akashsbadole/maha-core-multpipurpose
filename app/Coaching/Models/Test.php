<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_tests';

    protected $fillable = ['batch_id', 'name', 'on_date', 'max_marks'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function marks(): HasMany
    {
        return $this->hasMany(TestMark::class, 'test_id');
    }

    public function testMarks(): HasMany
    {
        return $this->hasMany(TestMark::class, 'test_id');
    }
}
