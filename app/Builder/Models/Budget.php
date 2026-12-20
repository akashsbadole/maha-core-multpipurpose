<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_budgets';

    protected $fillable = ['project_id', 'head', 'budget_paise'];

    protected function casts(): array
    {
        return ['budget_paise' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
