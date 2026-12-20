<?php

namespace App\Pharmacy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SaleLine extends Model
{
    use Auditable, BelongsToTenant;

    protected $fillable = ['invoice_id', 'batch_id', 'product_id', 'qty', 'mrp_paise'];
}
