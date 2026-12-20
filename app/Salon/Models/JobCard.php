<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobCard extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_job_cards';

    public const STATUSES = ['received', 'ready', 'delivered'];

    protected $fillable = [
        'party_id', 'item_desc', 'received_on', 'estimate_paise', 'approved_at',
        'warranty_until', 'status', 'delivered_on', 'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'estimate_paise' => 'integer',
            'approved_at' => 'datetime',
            'warranty_until' => 'date',
            'delivered_on' => 'date',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
