<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Milestone extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_milestones';

    protected $fillable = ['project_id', 'label', 'amount_paise', 'due_on', 'invoice_id', 'tds_pct', 'tds_paise', 'gst_rate'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'amount_paise' => 'integer', 'tds_paise' => 'integer', 'gst_rate' => 'decimal:2'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function runningBills(): HasMany
    {
        return $this->hasMany(RunningBill::class, 'milestone_id')->orderBy('on_date')->orderBy('id');
    }

    public function isOverdue(): bool
    {
        return $this->due_on !== null
            && $this->due_on->toDateString() < today()->toDateString()
            && ($this->invoice === null || $this->invoice->duePaise() > 0);
    }
}
