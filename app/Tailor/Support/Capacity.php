<?php

namespace App\Tailor\Support;

/** Pure daily-capacity check: overloaded when the day's count exceeds capacity. */
final class Capacity
{
    public static function isOverloaded(int $count, int $capacity): bool
    {
        return $count > $capacity;
    }
}
