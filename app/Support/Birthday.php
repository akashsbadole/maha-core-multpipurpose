<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/** Pure birthday-window maths shared by gym and salon lists. */
final class Birthday
{
    /** Next birthday on/after $from for someone born on $birthDate (Feb 29 → Feb 28 in non-leap years). */
    public static function nextBirthday(DateTimeInterface|string $birthDate, DateTimeInterface|string $from): CarbonImmutable
    {
        $birth = CarbonImmutable::parse($birthDate);
        $fromDate = CarbonImmutable::parse($from instanceof DateTimeInterface ? $from->format('Y-m-d') : $from)->startOfDay();

        $candidate = self::inYear($birth, (int) $fromDate->format('Y'));
        if ($candidate->lt($fromDate)) {
            $candidate = self::inYear($birth, (int) $fromDate->format('Y') + 1);
        }

        return $candidate;
    }

    public static function isWithin(DateTimeInterface|string $birthDate, DateTimeInterface|string $from, int $days = 7): bool
    {
        $fromDate = CarbonImmutable::parse($from instanceof DateTimeInterface ? $from->format('Y-m-d') : $from)->startOfDay();
        $next = self::nextBirthday($birthDate, $fromDate);

        return $next->lessThanOrEqualTo($fromDate->copy()->addDays($days));
    }

    private static function inYear(CarbonImmutable $birth, int $year): CarbonImmutable
    {
        $month = (int) $birth->format('m');
        $day = (int) $birth->format('d');
        // Feb 29 birthdays are observed on Feb 28 in non-leap years.
        $daysInMonth = CarbonImmutable::create($year, $month, 1)->daysInMonth;
        $day = min($day, $daysInMonth);

        return CarbonImmutable::create($year, $month, $day)->startOfDay();
    }
}
