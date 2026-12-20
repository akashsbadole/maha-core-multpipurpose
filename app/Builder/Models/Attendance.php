<?php

namespace App\Builder\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'builder_attendance';

    public const KINDS = ['day', 'piece'];

    protected $fillable = ['worker_id', 'project_id', 'on_date', 'kind', 'qty', 'rate_paise'];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'rate_paise' => 'integer'];
    }

    public function amountPaise(): int
    {
        return (int) round((float) $this->qty * (int) $this->rate_paise);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'worker_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
