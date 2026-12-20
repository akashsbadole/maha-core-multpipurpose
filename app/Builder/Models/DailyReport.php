<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReport extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_reports';

    protected $fillable = ['project_id', 'on_date', 'notes', 'photo_paths'];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'photo_paths' => 'array'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
