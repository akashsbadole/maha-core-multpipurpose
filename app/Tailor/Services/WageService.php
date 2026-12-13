<?php

namespace App\Tailor\Services;

use App\Models\PayablePayment;
use App\Services\PayableService;
use App\Support\Money;
use App\Tailor\Models\OrderItem;
use App\Tailor\Models\Worker;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WageService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    /**
     * Piece-rate wages earned in a period: sum of piece_rate_paise over items
     * completed in [from, to], credited to the item worker (or the order worker
     * when the item has none). Items with no worker at all are excluded.
     *
     * @return array<int, array{worker:Worker, worker_id:int, total_paise:int, count:int}> keyed by worker id
     */
    public function totals(string $from, string $to): array
    {
        $items = OrderItem::whereNotNull('completed_on')
            ->whereDate('completed_on', '>=', $from)
            ->whereDate('completed_on', '<=', $to)
            ->with('worker', 'order.worker')
            ->orderBy('completed_on')->orderBy('id')
            ->get();

        $totals = [];
        foreach ($items as $item) {
            $workerId = $item->resolvedWorkerId();
            if ($workerId === null) {
                continue;
            }

            $worker = $item->worker_id !== null
                ? $item->worker
                : $item->order?->worker;

            if ($worker === null) {
                $worker = Worker::whereKey($workerId)->first();
            }
            if ($worker === null) {
                continue;
            }

            $totals[$workerId] ??= ['worker' => $worker, 'worker_id' => $workerId, 'total_paise' => 0, 'count' => 0];
            $totals[$workerId]['total_paise'] += (int) $item->piece_rate_paise;
            $totals[$workerId]['count']++;
        }

        ksort($totals);

        return $totals;
    }

    /** Pay a worker: books a payable for the amount and pays it out in the same transaction. */
    public function payout(Worker $worker, string|int|float $rupees, string $method, ?string $date = null): PayablePayment
    {
        $amountPaise = Money::toPaise($rupees);
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Payout amount must be positive.');
        }

        $paidOn = $date ?? today()->toDateString();

        return DB::transaction(function () use ($worker, $amountPaise, $method, $paidOn) {
            $payable = $this->payables->recordPayable($worker, $amountPaise, $paidOn, null, 'Tailor wages');

            return $this->payables->recordOutboundPayment($worker, $amountPaise, [
                'method' => $method,
                'paid_on' => $paidOn,
            ], $payable->id);
        });
    }
}
