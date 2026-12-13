<?php

namespace App\Salon\Support;

/** Pure loyalty maths in integer paise / points. */
final class Loyalty
{
    /** Points earned for an amount paid: whole rupees paid × earn rate. */
    public static function pointsFor(int $paidPaise, int $earnPerRupee): int
    {
        if ($paidPaise <= 0 || $earnPerRupee <= 0) {
            return 0;
        }

        return intdiv($paidPaise, 100) * $earnPerRupee;
    }

    /** Cash value (paise) of redeeming $points at $redeemPaisePerPoint paise each. */
    public static function valuePaise(int $points, int $redeemPaisePerPoint): int
    {
        if ($points <= 0 || $redeemPaisePerPoint <= 0) {
            return 0;
        }

        return $points * $redeemPaisePerPoint;
    }
}
