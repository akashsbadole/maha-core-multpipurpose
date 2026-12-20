<?php

namespace App\Broker\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visit extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'broker_visits';

    protected $fillable = ['lead_id', 'property_id', 'scheduled_at', 'visited_at', 'feedback'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'visited_at' => 'datetime'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }
}
