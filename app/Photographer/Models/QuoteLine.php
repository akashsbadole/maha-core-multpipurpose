<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteLine extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'photo_quote_lines';

    protected $fillable = ['quote_id', 'description', 'qty', 'rate_paise', 'gst_rate'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'rate_paise' => 'integer'];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
