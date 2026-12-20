<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deliverable extends Model
{
    use Auditable, BelongsToTenant;

    public const STAGES = ['shortlist', 'edit', 'album_design', 'client_approval', 'print', 'delivered'];

    protected $table = 'photo_deliverables';

    protected $fillable = ['booking_id', 'stage', 'due_on', 'done_on', 'notes'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_on' => 'date'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function isOverdue(): bool
    {
        return $this->due_on !== null
            && $this->done_on === null
            && $this->stage !== 'delivered'
            && $this->due_on->lt(today());
    }
}
