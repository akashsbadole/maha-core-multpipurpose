<?php

namespace App\Gym\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Pure membership date maths (no DB, no clock reads inside except the defaults
 * documented per method — callers pass $today explicitly in tests).
 *
 * Period convention (defined here, used everywhere):
 *  - endDate(start, months) = start + months calendar months, overflowing days
 *    clamped (Jan 31 + 1 month = Feb 28, never Mar 3). The end date is that
 *    resulting date; a renewal therefore starts the next day (end_on + 1) so
 *    periods are contiguous with no overlap and no gap.
 */
final class MembershipDates
{
    /** Calendar month addition with day clamping, at midnight. */
    public static function endDate(DateTimeInterface|string $start, int $months): Carbon
    {
        if ($months < 1) {
            throw new InvalidArgumentException('Membership duration must be at least one month.');
        }

        $from = $start instanceof DateTimeInterface
            ? Carbon::parse($start->format('Y-m-d H:i:s'))
            : Carbon::parse((string) $start);

        return $from->startOfDay()->addMonthsNoOverflow($months);
    }

    /**
     * First day of the renewed period: the day after the current end when renewing
     * early (unused days are kept), or today when the membership has already lapsed
     * (currentEnd + 1 <= today in that case, so max() yields today).
     */
    public static function renewalStart(DateTimeInterface|string $currentEnd, DateTimeInterface|string $today): Carbon
    {
        $end = self::day($currentEnd);
        $now = self::day($today);
        $next = $end->copy()->addDay();

        return $next->greaterThan($now) ? $next : $now;
    }

    /** @return array{start: Carbon, end: Carbon} renewed period for a plan of $months months */
    public static function renewalPeriod(DateTimeInterface|string $currentEnd, DateTimeInterface|string $today, int $months): array
    {
        $start = self::renewalStart($currentEnd, $today);

        return ['start' => $start, 'end' => self::endDate($start, $months)];
    }

    /** Freeze: the end date moves out by the frozen days. */
    public static function shiftedEnd(DateTimeInterface|string $end, int $days): Carbon
    {
        if ($days < 1) {
            throw new InvalidArgumentException('Freeze days must be at least one.');
        }

        return self::day($end)->addDays($days);
    }

    public static function isActiveOn(DateTimeInterface|string $start, DateTimeInterface|string $end, DateTimeInterface|string $on): bool
    {
        $day = self::day($on);

        return self::day($start)->lessThanOrEqualTo($day) && $day->lessThanOrEqualTo(self::day($end));
    }

    /**
     * Next birthday occurrence on/after $today. Feb 29 birthdays are observed on
     * Feb 28 in non-leap years.
     */
    public static function nextBirthday(DateTimeInterface|string $birthDate, DateTimeInterface|string $today): Carbon
    {
        $birth = self::day($birthDate);
        $now = self::day($today);

        $candidate = self::birthdayInYear($birth, (int) $now->format('Y'));
        if ($candidate->lessThan($now)) {
            $candidate = self::birthdayInYear($birth, (int) $now->format('Y') + 1);
        }

        return $candidate;
    }

    public static function isBirthdayWithin(DateTimeInterface|string $birthDate, DateTimeInterface|string $today, int $days = 7): bool
    {
        $now = self::day($today);

        return self::nextBirthday($birthDate, $now)->lessThanOrEqualTo($now->copy()->addDays($days));
    }

    private static function birthdayInYear(Carbon $birth, int $year): Carbon
    {
        $month = (int) $birth->format('m');
        $day = (int) $birth->format('d');

        if ($month === 2 && $day === 29 && ! checkdate(2, 29, $year)) {
            $day = 28;
        }

        return Carbon::create($year, $month, $day)->startOfDay();
    }

    private static function day(DateTimeInterface|string $date): Carbon
    {
        return Carbon::parse($date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date)->startOfDay();
    }
}
