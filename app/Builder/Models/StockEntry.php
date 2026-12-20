<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockEntry extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_stock_entries';

    public const DIRECTIONS = ['in', 'out'];

    protected $fillable = ['project_id', 'item_name', 'direction', 'qty', 'unit', 'on_date', 'note'];

    protected function casts(): array
    {
        return ['on_date' => 'date'];
    }

    public function signedQty(): float
    {
        return ($this->direction === 'in' ? 1 : -1) * (float) $this->qty;
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
