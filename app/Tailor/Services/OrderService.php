<?php

namespace App\Tailor\Services;

use App\Models\Party;
use App\Models\Payment;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\WhatsAppLink;
use App\Tailor\Models\Order;
use App\Tailor\Models\OrderItem;
use App\Tailor\Models\Profile;
use App\Tailor\Models\Worker;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
        private readonly TenantContext $tenants,
    ) {
    }

    /**
     * Create an order with its items in one transaction.
     *
     * @param  array{party_id:int, garment_type:string, fabric_source?:string, delivery_on:string, rush_pct?:mixed, worker_id?:?int, original_order_id?:?int, profile_id?:?int, items:array<int,array<string,mixed>>}  $data
     *         Item amounts may be given as *_paise or as rupee `charge` / `piece_rate` values.
     */
    public function create(array $data): Order
    {
        $items = $data['items'] ?? [];
        if ($items === []) {
            throw new InvalidArgumentException('At least one order item is required.');
        }

        return DB::transaction(function () use ($data, $items) {
            $partyId = (int) ($data['party_id'] ?? 0);
            if (Party::whereKey($partyId)->first() === null) {
                throw new InvalidArgumentException('Customer not found for this business.');
            }

            $garmentType = (string) ($data['garment_type'] ?? 'other');
            $workerId = ! empty($data['worker_id']) ? (int) $data['worker_id'] : null;
            if ($workerId !== null && Worker::whereKey($workerId)->first() === null) {
                throw new InvalidArgumentException('Worker not found for this business.');
            }

            $originalOrderId = ! empty($data['original_order_id']) ? (int) $data['original_order_id'] : null;
            $profileId = ! empty($data['profile_id']) ? (int) $data['profile_id'] : null;

            if ($profileId === null && $originalOrderId !== null) {
                // An alteration copies the measurement snapshot of the original order.
                $original = Order::whereKey($originalOrderId)->first();
                $profileId = $original?->profile_id !== null ? (int) $original->profile_id : null;
            }
            if ($profileId === null) {
                $profile = Profile::where('party_id', $partyId)->where('garment_type', $garmentType)->first();
                $profileId = $profile?->id !== null ? (int) $profile->id : null;
            }

            $order = Order::create([
                'party_id' => $partyId,
                'garment_type' => $garmentType,
                'fabric_source' => (string) ($data['fabric_source'] ?? 'customer'),
                'delivery_on' => $data['delivery_on'],
                'status' => 'received',
                'rush_pct' => $data['rush_pct'] ?? 0,
                'worker_id' => $workerId,
                'original_order_id' => $originalOrderId,
                'profile_id' => $profileId,
                'trial_on' => $data['trial_on'] ?? null,
                'order_type' => in_array($data['order_type'] ?? 'standard', Order::ORDER_TYPES, true) ? ($data['order_type'] ?? 'standard') : 'standard',
                'deposit_paise' => isset($data['deposit_paise']) ? (int) $data['deposit_paise'] : (isset($data['deposit']) ? Money::toPaise($data['deposit']) : 0),
                'gst_rate' => $data['gst_rate'] ?? '0',
            ]);

            foreach (array_values($items) as $item) {
                $itemWorkerId = ! empty($item['worker_id']) ? (int) $item['worker_id'] : null;
                $pieceRate = $this->itemPaise($item, 'piece_rate_paise', 'piece_rate');
                if ($pieceRate === 0) {
                    $worker = Worker::whereKey($itemWorkerId ?? $workerId)->first();
                    $pieceRate = (int) ($worker?->piece_rate_paise ?? 0);
                }

                $fabricId = ! empty($item['fabric_id']) ? (int) $item['fabric_id'] : null;
                $fabricMeters = isset($item['fabric_meters']) && $item['fabric_meters'] !== '' ? (float) $item['fabric_meters'] : null;
                if ($fabricId !== null && $fabricMeters !== null && $fabricMeters > 0) {
                    $fabric = \App\Tailor\Models\Fabric::whereKey($fabricId)->lockForUpdate()->firstOrFail();
                    if ((float) $fabric->qty_meters < $fabricMeters) {
                        throw new InvalidArgumentException(__('tailor.fabric_stock_low', ['name' => $fabric->name]));
                    }
                    $fabric->qty_meters = round((float) $fabric->qty_meters - $fabricMeters, 3);
                    $fabric->save();
                }

                $order->items()->create([
                    'garment_type' => (string) ($item['garment_type'] ?? $garmentType),
                    'description' => trim((string) ($item['description'] ?? $garmentType)),
                    'charge_paise' => $this->itemPaise($item, 'charge_paise', 'charge'),
                    'worker_id' => $itemWorkerId,
                    'piece_rate_paise' => $pieceRate,
                    'fabric_id' => $fabricId,
                    'fabric_meters' => $fabricMeters,
                ]);
            }

            return $order->refresh();
        });
    }

    /** Advance paid when the order is booked; auto-applies to the delivery invoice. */
    public function recordAdvance(Order $order, string|int|float $rupees, string $method, ?string $date = null): Payment
    {
        $amountPaise = Money::toPaise($rupees);
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Advance amount must be positive.');
        }

        $party = $order->party ?? Party::whereKey($order->party_id)->firstOrFail();

        return $this->payments->record($party, $amountPaise, [
            'method' => $method,
            'paid_on' => $date ?? today()->toDateString(),
        ]);
    }

    public function setStatus(Order $order, string $status): Order
    {
        if (! in_array($status, Order::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown order status.');
        }

        $order->update(['status' => $status]);

        return $order->refresh();
    }

    /**
     * Mark one item done: stamps completed_on (today by default) and the worker
     * who did it (the given worker, else the item/order worker).
     */
    public function completeItem(int|OrderItem $item, ?int $workerId = null, ?string $date = null): OrderItem
    {
        return DB::transaction(function () use ($item, $workerId, $date) {
            $locked = $item instanceof OrderItem
                ? OrderItem::whereKey($item->getKey())->lockForUpdate()->firstOrFail()
                : OrderItem::whereKey($item)->lockForUpdate()->firstOrFail();

            $order = $locked->order()->first();
            $resolvedWorkerId = $workerId ?? ($locked->worker_id !== null ? (int) $locked->worker_id : ($order?->worker_id !== null ? (int) $order->worker_id : null));

            $pieceRate = (int) $locked->piece_rate_paise;
            if ($resolvedWorkerId !== null && $pieceRate === 0) {
                $worker = Worker::whereKey($resolvedWorkerId)->first();
                $pieceRate = (int) ($worker?->piece_rate_paise ?? 0);
            }

            $locked->update([
                'worker_id' => $resolvedWorkerId,
                'piece_rate_paise' => $pieceRate,
                'completed_on' => $date ?? today()->toDateString(),
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Deliver: bill the charges (+ rush surcharge line when rush_pct > 0) through
     * the core invoice service — advances already paid auto-apply there — then
     * take the delivery cash (capped at what is still due) and mark delivered.
     * A zero total creates no invoice. Invoice always precedes the payment.
     */
    public function deliver(Order $order, string|int|float $cashRupees = 0, string $method = 'cash', ?string $date = null): Order
    {
        return DB::transaction(function () use ($order, $cashRupees, $method, $date) {
            $locked = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === 'delivered') {
                return $locked; // idempotent: never bill the same order twice
            }

            $locked->loadMissing('party');
            $items = $locked->items()->orderBy('id')->get();
            $subtotal = (int) $items->sum('charge_paise');
            $rushPaise = (float) $locked->rush_pct > 0 && $subtotal > 0
                ? (int) round($subtotal * (float) $locked->rush_pct / 100)
                : 0;
            $total = $subtotal + $rushPaise;
            $paidOn = $date ?? today()->toDateString();

            if ($total > 0) {
                $lines = $items->map(fn (OrderItem $item) => [
                    'description' => $item->description !== '' ? $item->description : $item->garment_type,
                    'qty' => 1,
                    'rate' => Money::rupees((int) $item->charge_paise),
                    'gst_rate' => (string) $locked->gst_rate,
                ])->all();

                if ($rushPaise > 0) {
                    $lines[] = [
                        'description' => 'Rush charge',
                        'qty' => 1,
                        'rate' => Money::rupees($rushPaise),
                        'gst_rate' => (string) $locked->gst_rate,
                    ];
                }

                $invoice = $this->invoices->create($locked->party, [
                    'issue_date' => $paidOn,
                    'lines' => $lines,
                    'theme' => 'colorful',
                ]);
                $locked->invoice_id = $invoice->id;

                $cashPaise = Money::toPaise($cashRupees);
                $duePaise = $invoice->fresh()->duePaise();
                if ($cashPaise > 0 && $duePaise > 0) {
                    $this->payments->record($locked->party, min($cashPaise, $duePaise), [
                        'method' => $method,
                        'paid_on' => $paidOn,
                    ], $invoice->id);
                }
            }

            $locked->status = 'delivered';
            $locked->save();

            return $locked->refresh();
        });
    }

    /** @return Collection<int, Order> */
    public function dueThisWeek(): Collection
    {
        return Order::dueThisWeek()->with('party', 'worker')->orderBy('delivery_on')->orderBy('id')->get();
    }

    /** @return Collection<int, Order> */
    public function overdue(): Collection
    {
        return Order::overdue()->with('party', 'worker')->orderBy('delivery_on')->orderBy('id')->get();
    }

    /** @return Collection<int, Order> */
    public function readyOrders(): Collection
    {
        return Order::where('status', 'ready')->with('party', 'worker')->orderBy('delivery_on')->orderBy('id')->get();
    }

    /** One-tap Marathi WhatsApp "your garment is ready" link for a ready order. */
    public function readyWhatsAppLink(Order $order): ?string
    {
        $order->loadMissing('party');
        $phone = $order->party?->phone;
        if (! filled($phone)) {
            return null;
        }

        $garment = __('tailor.garment_' . $order->garment_type, [], 'mr');
        $message = __('tailor.ready_msg', [
            'name' => $order->party->name,
            'garment' => $garment === 'tailor.garment_' . $order->garment_type ? $order->garment_type : $garment,
            'business' => $this->tenants->get()?->name ?? '',
        ], 'mr');

        return WhatsAppLink::to($phone, $message);
    }

    /** @param  array<string, mixed>  $item */
    private function itemPaise(array $item, string $paiseKey, string $rupeeKey): int
    {
        if (isset($item[$paiseKey]) && $item[$paiseKey] !== '' && $item[$paiseKey] !== null) {
            return max(0, (int) $item[$paiseKey]);
        }

        return Money::toPaise($item[$rupeeKey] ?? 0);
    }
}
