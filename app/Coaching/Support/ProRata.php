<?php

namespace App\Coaching\Support;

use Carbon\CarbonImmutable;

/** Pure pro-rata fee maths for partial months. */
final class ProRata
{
    /** Days of $period ('Y-m') overlapped by [$from, $to] (null $to = period end). */
    public static function overlapDays(string $period, string $from, ?string $to): int
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', $period . '-01')->startOfDay();
        $end = $start->endOfMonth()->startOfDay();
        $s = CarbonImmutable::parse($from)->startOfDay();
        $e = $to ? CarbonImmutable::parse($to)->startOfDay() : $end;

        $fromDate = $s->greaterThan($start) ? $s : $start;
        $toDate = $e->lessThan($end) ? $e : $end;
        if ($toDate->lessThan($fromDate)) {
            return 0;
        }

        return (int) round(($toDate->getTimestamp() - $fromDate->getTimestamp()) / 86400) + 1;
    }

    public static function daysInMonth(string $period): int
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $period . '-01')->daysInMonth;
    }

    /** Fee for the overlapped part of the month, rounded to paise. */
    public static function feeFor(int $monthlyFeePaise, string $period, string $from, ?string $to): int
    {
        if ($monthlyFeePaise <= 0) {
            return 0;
        }
        $days = self::overlapDays($period, $from, $to);
        if ($days <= 0) {
            return 0;
        }

        return (int) round($monthlyFeePaise * $days / self::daysInMonth($period));
    }
}
