<?php

namespace App\Tailor\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'tailor_workers';

    protected $fillable = ['name', 'phone', 'piece_rate_paise'];

    protected function casts(): array
    {
        return ['piece_rate_paise' => 'integer'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'worker_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'worker_id');
    }
}
