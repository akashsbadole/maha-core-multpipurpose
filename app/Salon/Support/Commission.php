<?php

namespace App\Salon\Support;

/** Pure staff-commission maths. */
final class Commission
{
    /** Commission (paise) on one line: round(linePaise × pct / 100). */
    public static function amountFor(int $linePaise, string|int|float $pct): int
    {
        if ($linePaise <= 0) {
            return 0;
        }

        $rate = (float) str_replace(',', '', (string) $pct);
        if ($rate <= 0) {
            return 0;
        }

        return (int) round($linePaise * $rate / 100);
    }
}
