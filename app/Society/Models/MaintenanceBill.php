<?php

namespace App\Society\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceBill extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['bill_run_id', 'flat_id', 'invoice_id', 'period'];

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
