<?php

namespace App\Catalogue\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Entry extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'catalogue_entries';

    protected $fillable = [
        'tenant_id', 'profile_name', 'company_name', 'url', 'description',
        'price_paise', 'photo_path', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price_paise' => 'int',
            'sort_order' => 'int',
        ];
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class, 'catalogue_entry_id');
    }
}
