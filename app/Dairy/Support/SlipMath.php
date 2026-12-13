<?php

namespace App\Dairy\Support;

use InvalidArgumentException;

/** Pure weighing-slip maths. */
final class SlipMath
{
    public static function netKg(string|float $gross, string|float $tare): string
    {
        if ((float) $tare < 0 || (float) $gross < (float) $tare) {
            throw new InvalidArgumentException('Tare cannot exceed gross weight.');
        }

        return rtrim(rtrim(number_format(round((float) $gross - (float) $tare, 3), 3, '.', ''), '0'), '.') ?: '0';
    }

    public static function amountPaise(string|float $netKg, int $ratePaisePerKg): int
    {
        return (int) round((float) $netKg * $ratePaisePerKg);
    }

    public static function collectionAmountPaise(string|float $litres, int $ratePaisePerLitre): int
    {
        return (int) round((float) $litres * $ratePaisePerLitre);
    }
}
