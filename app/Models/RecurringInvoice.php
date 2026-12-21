<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringInvoice extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = [
        'party_id', 'name', 'frequency', 'next_run_on', 'last_run_on', 'ends_on', 'is_active', 'payload',
        'last_invoice_id', 'last_error', 'last_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'next_run_on' => 'date',
            'last_run_on' => 'date',
            'ends_on' => 'date',
            'last_generated_at' => 'datetime',
            'is_active' => 'boolean',
            'payload' => 'array',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
