<?php

namespace App\Support;

use DateTimeImmutable;

final class DateInput
{
    /** A real calendar date (Y-m-d) that is not in the future; anything else falls back to $today. */
    public static function pastOrToday(?string $input, string $today): string
    {
        if ($input === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
            return $today;
        }

        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $input);

        if ($d === false || $d->format('Y-m-d') !== $input || $input > $today) {
            return $today;
        }

        return $input;
    }
}
