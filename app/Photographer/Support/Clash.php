<?php

namespace App\Photographer\Support;

use App\Photographer\Models\Booking;
use DateTimeInterface;

/**
 * Pure time-overlap check for crew clashes.
 *
 * A booking without times occupies the whole day: overlaps() has no date
 * context, so it returns true whenever either side lacks a start or end
 * (the caller must only compare bookings on the same event_on).
 * bookingsOverlap() adds that same-day guard.
 */
final class Clash
{
    public static function overlaps(mixed $aFrom, mixed $aTo, mixed $bFrom, mixed $bTo): bool
    {
        $a1 = self::minutes($aFrom);
        $a2 = self::minutes($aTo);
        $b1 = self::minutes($bFrom);
        $b2 = self::minutes($bTo);

        if ($a1 === null || $a2 === null || $b1 === null || $b2 === null) {
            return true;
        }

        return $a1 < $b2 && $a2 > $b1;
    }

    public static function bookingsOverlap(Booking $a, Booking $b): bool
    {
        if (self::dateString($a->event_on) !== self::dateString($b->event_on)) {
            return false;
        }

        return self::overlaps($a->time_from, $a->time_to, $b->time_from, $b->time_to);
    }

    private static function minutes(mixed $time): ?int
    {
        if ($time === null || $time === '') {
            return null;
        }
        if ($time instanceof DateTimeInterface) {
            return (int) $time->format('H') * 60 + (int) $time->format('i');
        }
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim((string) $time), $m)) {
            return null;
        }

        return ((int) $m[1]) * 60 + (int) $m[2];
    }

    private static function dateString(mixed $date): ?string
    {
        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return $date !== null ? substr((string) $date, 0, 10) : null;
    }
}
