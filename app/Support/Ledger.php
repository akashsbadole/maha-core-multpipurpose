<?php

namespace App\Support;

final class Ledger
{
    /**
     * Build a running-balance statement. Positive balance = customer owes us.
     *
     * @param  array<int, array{date:string, kind:string, id:int, label:string, amount_paise:int}>  $entries
     *         kind is "invoice" (debit) or "payment" (credit); date is Y-m-d.
     * @return array{rows: array<int, array<string,mixed>>, closing_paise:int}
     */
    public static function statement(int $openingPaise, array $entries): array
    {
        usort($entries, static function (array $a, array $b): int {
            return [$a['date'], $a['kind'] === 'invoice' ? 0 : 1, $a['id']]
                <=> [$b['date'], $b['kind'] === 'invoice' ? 0 : 1, $b['id']];
        });

        $balance = $openingPaise;
        $rows = [[
            'date' => null, 'kind' => 'opening', 'id' => 0, 'label' => '',
            'debit_paise' => 0, 'credit_paise' => 0, 'balance_paise' => $balance,
        ]];

        foreach ($entries as $e) {
            $debit = $e['kind'] === 'invoice' ? $e['amount_paise'] : 0;
            $credit = $e['kind'] === 'payment' ? $e['amount_paise'] : 0;
            $balance += $debit - $credit;

            $rows[] = [
                'date' => $e['date'], 'kind' => $e['kind'], 'id' => $e['id'], 'label' => $e['label'],
                'debit_paise' => $debit, 'credit_paise' => $credit, 'balance_paise' => $balance,
            ];
        }

        return ['rows' => $rows, 'closing_paise' => $balance];
    }
}
