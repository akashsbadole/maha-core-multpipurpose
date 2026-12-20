<?php

namespace App\Tailor\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'tailor_orders';

    public const STATUSES = ['received', 'cutting', 'stitching', 'finishing', 'ready', 'delivered'];

    public const FABRIC_SOURCES = ['customer', 'shop'];

    protected $fillable = [
        'party_id', 'garment_type', 'fabric_source', 'delivery_on', 'status', 'rush_pct',
        'worker_id', 'original_order_id', 'profile_id', 'invoice_id', 'trial_on', 'order_type', 'deposit_paise', 'gst_rate',
    ];

    public const ORDER_TYPES = ['standard', 'readymade', 'rental'];

    protected function casts(): array
    {
        return [
            'delivery_on' => 'date',
            'trial_on' => 'date',
            'deposit_paise' => 'integer',
            'rush_pct' => 'decimal:2',
            'gst_rate' => 'decimal:2',
        ];
    }

    public function scopeNotDelivered(Builder $q): Builder
    {
        return $q->where('tailor_orders.status', '<>', 'delivered');
    }

    /** Delivery due today through the next 7 days, not yet delivered. */
    public function scopeDueThisWeek(Builder $q): Builder
    {
        return $q->notDelivered()
            ->whereBetween('tailor_orders.delivery_on', [today()->toDateString(), today()->addDays(7)->toDateString()]);
    }

    /** Delivery date already passed and not yet delivered. */
    public function scopeOverdue(Builder $q): Builder
    {
        return $q->notDelivered()
            ->whereDate('tailor_orders.delivery_on', '<', today());
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'worker_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function originalOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'original_order_id');
    }

    public function alterations(): HasMany
    {
        return $this->hasMany(Order::class, 'original_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }
}
