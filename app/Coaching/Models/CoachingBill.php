<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachingBill extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_bills';

    protected $fillable = ['party_id', 'period', 'invoice_id'];

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
