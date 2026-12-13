<?php

namespace App\Builder\Support;

/** Pure budget-vs-actual rows per cost head. */
final class BudgetReport
{
    /**
     * @param  array<string,int>  $budgetsByHead
     * @param  array<string,int>  $actualsByHead
     * @return array<int,array{head:string,budget_paise:int,actual_paise:int,variance_paise:int}>
     */
    public static function rows(array $budgetsByHead, array $actualsByHead, array $heads): array
    {
        $out = [];
        foreach ($heads as $head) {
            $budget = (int) ($budgetsByHead[$head] ?? 0);
            $actual = (int) ($actualsByHead[$head] ?? 0);
            $out[] = [
                'head' => $head,
                'budget_paise' => $budget,
                'actual_paise' => $actual,
                'variance_paise' => $budget - $actual,
            ];
        }

        return $out;
    }
}
