<?php

namespace App\Tailor\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'tailor_order_items';

    protected $fillable = [
        'order_id', 'garment_type', 'description', 'charge_paise',
        'worker_id', 'piece_rate_paise', 'completed_on', 'fabric_id', 'fabric_meters',
    ];

    protected function casts(): array
    {
        return [
            'charge_paise' => 'integer',
            'piece_rate_paise' => 'integer',
            'completed_on' => 'date',
        ];
    }

    /** The worker who earns this item's piece rate: item worker, else the order's worker. */
    public function resolvedWorkerId(): ?int
    {
        return $this->worker_id !== null ? (int) $this->worker_id : ($this->order?->worker_id !== null ? (int) $this->order->worker_id : null);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'worker_id');
    }

    public function fabric(): BelongsTo
    {
        return $this->belongsTo(Fabric::class, 'fabric_id');
    }
}
