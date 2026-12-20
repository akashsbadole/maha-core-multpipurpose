<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    use Auditable, BelongsToTenant;

    public const STATUS_OPENED = 'opened';   // manual wa.me link opened by the shop owner
    public const STATUS_SENT = 'sent';       // sent through the WhatsApp Cloud API
    public const STATUS_FAILED = 'failed';

    protected $fillable = ['party_id', 'invoice_id', 'channel', 'message', 'status', 'sent_at', 'error'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
