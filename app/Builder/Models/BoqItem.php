<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoqItem extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_boq_items';

    protected $fillable = ['project_id', 'description', 'unit', 'qty', 'rate_paise', 'head'];

    protected function casts(): array
    {
        return ['rate_paise' => 'integer'];
    }

    public function amountPaise(): int
    {
        return (int) round((float) $this->qty * (int) $this->rate_paise);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
