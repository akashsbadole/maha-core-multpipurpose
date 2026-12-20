<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_projects';

    public const HEADS = ['material', 'labour', 'subcontractor', 'machinery'];

    protected $fillable = ['name', 'client_party_id', 'contract_paise'];

    protected function casts(): array
    {
        return ['contract_paise' => 'integer'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'client_party_id');
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class, 'project_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'project_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(Attendance::class, 'project_id');
    }

    public function stockEntries(): HasMany
    {
        return $this->hasMany(StockEntry::class, 'project_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class, 'project_id')->orderBy('due_on')->orderBy('id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(DailyReport::class, 'project_id')->orderByDesc('on_date')->orderByDesc('id');
    }

    public function boqItems(): HasMany
    {
        return $this->hasMany(BoqItem::class, 'project_id')->orderBy('id');
    }
}
