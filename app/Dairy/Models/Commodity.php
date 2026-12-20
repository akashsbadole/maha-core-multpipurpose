<?php

namespace App\Dairy\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commodity extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'dairy_commodities';

    protected $fillable = ['name'];

    public function rates(): HasMany
    {
        return $this->hasMany(DailyRate::class, 'commodity_id')->orderByDesc('on_date');
    }

    public function slips(): HasMany
    {
        return $this->hasMany(Slip::class, 'commodity_id');
    }
}
