<?php

namespace App\Society\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    use Auditable, BelongsToTenant;

    public const CATEGORIES = ['plumbing', 'electrical', 'lift', 'security', 'cleaning', 'parking', 'other'];
    public const STATUSES = ['open', 'in_progress', 'resolved'];

    protected $fillable = ['flat_id', 'category', 'title', 'description', 'status', 'resolution_note', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }
}
