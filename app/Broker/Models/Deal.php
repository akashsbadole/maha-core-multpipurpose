<?php

namespace App\Broker\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deal extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'broker_deals';

    protected $fillable = [
        'lead_id', 'property_id', 'party_id', 'commission_pct', 'commission_paise', 'gst_rate', 'due_on', 'invoice_id',
    ];

    protected function casts(): array
    {
        return ['commission_paise' => 'integer', 'due_on' => 'date', 'gst_rate' => 'decimal:2'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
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
