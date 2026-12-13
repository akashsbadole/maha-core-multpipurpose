<?php

namespace App\Dairy\Services;

use App\Models\PayablePayment;
use App\Models\Party;
use App\Dairy\Models\Collection;
use App\Dairy\Models\Cycle;

class PassbookService
{
    /** @return array{entries: array<int,array<string,mixed>>, total_paise:int} */
    public function entries(Party $farmer, string $from, string $to): array
    {
        $entries = [];

        foreach (Collection::where('farmer_party_id', $farmer->id)
            ->whereBetween('on_date', [$from, $to])->orderBy('on_date')->orderBy('session')->get() as $c) {
            $entries[] = [
                'date' => $c->on_date->toDateString(),
                'label' => __('dairy.session_' . $c->session) . ' · ' . rtrim(rtrim((string) $c->litres, '0'), '.') . ' L · ' . __('dairy.fat') . ' ' . rtrim(rtrim((string) $c->fat_pct, '0'), '.') . '%',
                'credit_paise' => (int) $c->amount_paise,
                'debit_paise' => 0,
            ];
        }

        foreach (Cycle::where('farmer_party_id', $farmer->id)
            ->whereBetween('from_on', [$from, $to])->with('deductions')->orderBy('from_on')->get() as $cycle) {
            $deductionTotal = (int) $cycle->deductions->sum('amount_paise');
            $entries[] = [
                'date' => $cycle->to_on->toDateString(),
                'label' => __('dairy.cycle') . ' ' . $cycle->from_on->format('d/m') . '–' . $cycle->to_on->format('d/m')
                    . ($deductionTotal > 0 ? ' (' . __('dairy.deductions') . ' −' . \App\Support\Money::inr($deductionTotal) . ')' : ''),
                'credit_paise' => 0,
                'debit_paise' => 0, // cycle itself is a statement, money moves via payable payments below
            ];
        }

        foreach (PayablePayment::where('payee_type', Party::class)->where('payee_id', $farmer->id)
            ->where('kind', PayablePayment::KIND_PAYABLE)
            ->whereBetween('paid_on', [$from, $to])->orderBy('paid_on')->get() as $p) {
            $entries[] = [
                'date' => $p->paid_on->toDateString(),
                'label' => __('dairy.payment') . ' · ' . strtoupper($p->method),
                'credit_paise' => 0,
                'debit_paise' => (int) $p->amount_paise,
            ];
        }

        usort($entries, fn ($a, $b) => strcmp($a['date'], $b['date']));

        $total = 0;
        foreach ($entries as &$e) {
            $total += $e['credit_paise'] - $e['debit_paise'];
            $e['balance_paise'] = $total;
        }

        return ['entries' => $entries, 'total_paise' => $total];
    }
}
