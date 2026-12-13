<?php

namespace App\Transport\Support;

use DateTimeImmutable;

/** Pending-freight ageing buckets. Same thresholds as Retail\Support\Aging. */
final class Aging
{
    public const BUCKETS = ['0-30', '31-60', '61-90', '90+'];

    public static function bucket(int $days): string
    {
        $days = max(0, $days);

        return match (true) {
            $days <= 30 => '0-30',
            $days <= 60 => '31-60',
            $days <= 90 => '61-90',
            default => '90+',
        };
    }

    /** Whole days from $from to $to (negative when $to is before $from, clamped to the same rule as Retail). */
    public static function daysBetween(string $from, string $to): int
    {
        $diff = (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to));

        return $diff->invert ? 0 : (int) $diff->days;
    }
}
