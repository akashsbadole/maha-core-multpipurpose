<?php

namespace App\DrivingSchool\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseMilestone extends Model
{
    use Auditable, BelongsToTenant;

    public const KINDS = ['learner', 'permanent'];
    public const STATUSES = ['not_started', 'in_progress', 'completed'];

    protected $table = 'driving_license_milestones';

    protected $fillable = ['student_id', 'kind', 'status', 'target_on', 'completed_on', 'reference', 'notes'];

    protected function casts(): array
    {
        return ['target_on' => 'date', 'completed_on' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
