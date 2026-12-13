<?php

namespace App\Agri\Support;

final class SeasonRecovery
{
    public static function recoveryPct(int $netDuePaiseTotal, int $paidPaise): float
    {
        if ($netDuePaiseTotal <= 0) {
            return 0.0;
        }

        return round($paidPaise * 100.0 / $netDuePaiseTotal, 1);
    }
}
