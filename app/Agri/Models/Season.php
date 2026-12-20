<?php

namespace App\Agri\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Season extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'agri_seasons';

    protected $fillable = ['name', 'year_label', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function creditSales(): HasMany
    {
        return $this->hasMany(CreditSale::class, 'season_id');
    }

    public function label(): string
    {
        return trim($this->name . ($this->year_label ? ' ' . $this->year_label : ''));
    }
}
