<?php

namespace App\Models;

use App\Support\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use Auditable;

    public const CATEGORIES = ['general', 'billing', 'bug', 'how_to', 'account'];

    public const PRIORITIES = ['low', 'normal', 'high'];

    public const STATUSES = ['open', 'answered', 'closed'];

    protected $fillable = [
        'tenant_id', 'created_by', 'subject', 'category', 'priority', 'status',
        'last_reply_at', 'tenant_read_at', 'admin_read_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'last_reply_at' => 'datetime',
            'tenant_read_at' => 'datetime',
            'admin_read_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(SupportReply::class, 'ticket_id')->orderBy('id');
    }

    public function visibleReplies(): HasMany
    {
        return $this->replies()->where('is_internal_note', false);
    }
}
