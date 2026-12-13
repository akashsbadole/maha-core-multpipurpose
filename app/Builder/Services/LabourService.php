<?php

namespace App\Builder\Services;

use App\Models\PayablePayment;
use App\Services\PayableService;
use App\Support\Money;
use App\Builder\Models\Attendance;
use App\Builder\Models\Project;
use App\Builder\Models\Worker;
use App\Builder\Support\Wage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LabourService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    public function markAttendance(Worker $worker, Project $project, string $date, string $kind = 'day', string|float $qty = 1, ?int $ratePaise = null): Attendance
    {
        if (! in_array($kind, Attendance::KINDS, true)) {
            throw new InvalidArgumentException(__('builder.kind_invalid'));
        }
        $rate = $ratePaise ?? (int) $worker->default_rate_paise;

        return Attendance::updateOrCreate(
            ['worker_id' => $worker->id, 'project_id' => $project->id, 'on_date' => $date],
            ['kind' => $kind, 'qty' => $qty, 'rate_paise' => $rate],
        );
    }

    /** @return array<int, array{worker:Worker, amount_paise:int, rows:array}> */
    public function weeklySheet(Project $project, string $from, string $to): array
    {
        $rows = Attendance::where('project_id', $project->id)
            ->whereDate('on_date', '>=', $from)->whereDate('on_date', '<=', $to)
            ->with('worker')->orderBy('on_date')->orderBy('id')->get();

        $out = [];
        foreach ($rows as $row) {
            $id = $row->worker_id;
            $out[$id] ??= ['worker' => $row->worker, 'amount_paise' => 0, 'rows' => []];
            $out[$id]['amount_paise'] += $row->amountPaise();
            $out[$id]['rows'][] = $row;
        }

        return $out;
    }

    public function accruedInRange(Worker $worker, Project $project, string $from, string $to): int
    {
        return (int) Attendance::where('worker_id', $worker->id)->where('project_id', $project->id)
            ->whereDate('on_date', '>=', $from)->whereDate('on_date', '<=', $to)
            ->get()->sum(fn (Attendance $a) => $a->amountPaise());
    }

    public function workerAdvance(Worker $worker, string|int|float $rupees, string $method, string $date): PayablePayment
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('builder.amount_positive'));
        }

        return DB::transaction(function () use ($worker, $amount, $method, $date) {
            $payable = $this->payables->recordPayable($worker, $amount, $date, null, __('builder.labour_advance'));

            return $this->payables->recordOutboundPayment($worker, $amount, [
                'method' => $method, 'paid_on' => $date,
            ], $payable->id);
        });
    }

    public function payoutWorker(Worker $worker, string|int|float $rupees, string $method, string $date): PayablePayment
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('builder.amount_positive'));
        }

        return DB::transaction(function () use ($worker, $amount, $method, $date) {
            $payable = $this->payables->recordPayable($worker, $amount, $date, null, __('builder.wages'));

            return $this->payables->recordOutboundPayment($worker, $amount, [
                'method' => $method, 'paid_on' => $date,
            ], $payable->id);
        });
    }
}
