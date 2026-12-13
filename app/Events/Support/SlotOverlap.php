<?php

namespace App\Events\Support;

use Carbon\CarbonInterface;

/**
 * Pure slot-overlap rule for venue bookings.
 *
 * Two bookings overlap when their (inclusive) date ranges intersect AND
 * they share a slot: either booking being full_day clashes with any slot,
 * otherwise morning clashes only with morning and evening only with evening.
 */
final class SlotOverlap
{
    public static function overlaps(
        string|CarbonInterface $aFrom,
        string|CarbonInterface $aTo,
        string $aSlot,
        string|CarbonInterface $bFrom,
        string|CarbonInterface $bTo,
        string $bSlot,
    ): bool {
        $aFrom = self::day($aFrom);
        $aTo = self::day($aTo);
        $bFrom = self::day($bFrom);
        $bTo = self::day($bTo);

        if ($aFrom === null || $aTo === null || $bFrom === null || $bTo === null) {
            return false;
        }

        // Date ranges intersect (endpoints are inclusive, so touching
        // ranges share the boundary day). Y-m-d strings compare lexically.
        if ($aFrom > $bTo || $bFrom > $aTo) {
            return false;
        }

        $aSlot = strtolower(trim($aSlot));
        $bSlot = strtolower(trim($bSlot));

        return $aSlot === 'full_day' || $bSlot === 'full_day' || $aSlot === $bSlot;
    }

    private static function day(string|CarbonInterface $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Accept a plain date or a date-time string (first 10 chars win).
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1) {
            return substr($value, 0, 10);
        }

        $parsed = strtotime($value);

        return $parsed === false ? null : date('Y-m-d', $parsed);
    }
}
