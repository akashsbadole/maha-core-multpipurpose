<?php

namespace App\Agri\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Models\Payable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Purchase extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'agri_purchases';

    protected $fillable = [
        'company_party_id', 'product_id', 'qty', 'rate_paise', 'company_invoice_no', 'received_on', 'payable_id',
    ];

    protected function casts(): array
    {
        return ['received_on' => 'date', 'rate_paise' => 'integer'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'company_party_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }
}
