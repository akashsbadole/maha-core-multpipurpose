<?php

namespace App\Transport\Support;

/** Plain trip maths in paise: freight earned minus trip expenses. */
final class TripProfit
{
    public static function profit(int $freightPaise, int $expensesPaise): int
    {
        return $freightPaise - $expensesPaise;
    }
}
