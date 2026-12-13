<?php

namespace App\Builder\Models;

use App\Models\Invoice;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunningBill extends Model
{
    use BelongsToTenant;

    protected $table = 'builder_running_bills';

    protected $fillable = ['milestone_id', 'on_date', 'qty_done', 'amount_paise', 'notes', 'invoice_id'];

    protected function casts(): array
    {
        return ['on_date' => 'date', 'amount_paise' => 'integer'];
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class, 'milestone_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
