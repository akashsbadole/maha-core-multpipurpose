<?php

namespace App\Society\Support;

use InvalidArgumentException;

/** Billing period in "YYYY-MM" form. */
final class Period
{
    /** @return array{0:int,1:int} [year, month] */
    public static function parse(string $period): array
    {
        if (! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $period, $m)) {
            throw new InvalidArgumentException('Period must look like 2026-12.');
        }

        return [(int) $m[1], (int) $m[2]];
    }

    /** @param array<int,string> $monthNames month number (1-12) => name */
    public static function label(string $period, array $monthNames): string
    {
        [$year, $month] = self::parse($period);

        return ($monthNames[$month] ?? throw new InvalidArgumentException('Missing month name.')) . ' ' . $year;
    }
}
