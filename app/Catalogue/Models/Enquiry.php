<?php

namespace App\Catalogue\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enquiry extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'catalogue_enquiries';

    public const STATUSES = ['new', 'contacted', 'follow_up', 'converted', 'closed'];

    public const KINDS = ['enquiry', 'message', 'call', 'other'];

    public const SOURCES = ['public_form', 'manual'];

    protected $fillable = [
        'tenant_id', 'catalogue_entry_id', 'entry_title', 'source', 'kind', 'name', 'phone',
        'message', 'status', 'follow_up_on', 'party_id', 'notes',
    ];

    protected function casts(): array
    {
        return ['follow_up_on' => 'date'];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'catalogue_entry_id');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query->whereIn('status', ['new', 'contacted', 'follow_up'])
            ->whereNotNull('follow_up_on')
            ->whereDate('follow_up_on', '<=', today());
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['converted', 'closed']);
    }
}
