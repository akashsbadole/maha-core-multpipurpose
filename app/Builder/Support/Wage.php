<?php

namespace App\Builder\Support;

final class Wage
{
    public static function amount(string|float $qty, int $ratePaise): int
    {
        return (int) round((float) $qty * $ratePaise);
    }
}
