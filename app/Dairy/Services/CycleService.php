<?php

namespace App\Dairy\Services;

use App\Models\Party;
use App\Models\PayablePayment;
use App\Services\PayableService;
use App\Support\Money;
use App\Dairy\Models\Collection;
use App\Dairy\Models\Cycle;
use App\Dairy\Models\Deduction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CycleService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    /** @param array<int,array{kind:string,label?:?string,amount:mixed}> $deductions rupee amounts */
    public function closeCycle(Party $farmer, string $from, string $to, array $deductions = [], string|float $bonusPct = 0): Cycle
    {
        return DB::transaction(function () use ($farmer, $from, $to, $deductions, $bonusPct) {
            $gross = (int) Collection::where('farmer_party_id', $farmer->id)
                ->whereBetween('on_date', [$from, $to])->sum('amount_paise');

            $cycle = Cycle::create([
                'farmer_party_id' => $farmer->id,
                'from_on' => $from, 'to_on' => $to,
                'gross_paise' => $gross, 'net_payable_paise' => $gross,
            ]);

            $totalDeductions = 0;
            foreach (array_values(array_filter($deductions, fn ($d) => Money::toPaise($d['amount'] ?? 0) > 0)) as $d) {
                if (! in_array($d['kind'] ?? 'other', Deduction::KINDS, true)) {
                    throw new InvalidArgumentException(__('dairy.deduction_kind_invalid'));
                }
                $amount = Money::toPaise($d['amount']);
                $totalDeductions += $amount;
                $cycle->deductions()->create([
                    'kind' => $d['kind'], 'label' => $d['label'] ?? null, 'amount_paise' => $amount,
                ]);
            }

            $bonus = (int) round($gross * (float) $bonusPct / 100);
            $net = $gross - $totalDeductions + $bonus;
            if ($net < 0) {
                throw new InvalidArgumentException(__('dairy.deductions_exceed_gross'));
            }
            $cycle->net_payable_paise = $net;
            $cycle->bonus_pct = $bonusPct;
            $cycle->bonus_paise = $bonus;
            $cycle->save();

            if ($net > 0) {
                $payable = $this->payables->recordPayable($farmer, $net, $to, $cycle);
                $cycle->update(['payable_id' => $payable->id]);
            }

            return $cycle->refresh();
        });
    }

    public function payCycle(Cycle $cycle, string|int|float $rupees, string $method, string $date): PayablePayment
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('dairy.amount_positive'));
        }
        $farmer = $cycle->farmer;

        return $this->payables->recordOutboundPayment($farmer, $amount, [
            'method' => $method, 'paid_on' => $date,
        ], $cycle->payable_id);
    }

    /** Advance paid to a farmer before a cycle closes (excess stays advance-to-payee). */
    public function advanceToFarmer(Party $farmer, string|int|float $rupees, string $method, string $date): PayablePayment
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('dairy.amount_positive'));
        }

        return $this->payables->recordOutboundPayment($farmer, $amount, [
            'method' => $method, 'paid_on' => $date,
        ]);
    }
}
