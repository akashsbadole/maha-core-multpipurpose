<?php

namespace App\Dairy\Support;

/** Pure rate-band lookup: first matching line wins (input order = contract order). */
final class RateLookup
{
    /**
     * @param  array<int,array<string,mixed>>  $lines  fat_min/fat_max, snf_min/snf_max (nullable), rate_paise_per_litre
     */
    public static function findRate(array $lines, string|float $fat, string|float $snf): ?int
    {
        $fat = (float) $fat;
        $snf = (float) $snf;

        foreach ($lines as $line) {
            if ($fat < (float) $line['fat_min'] || $fat > (float) $line['fat_max']) {
                continue;
            }
            $snfMin = $line['snf_min'] ?? null;
            $snfMax = $line['snf_max'] ?? null;
            if ($snfMin !== null && $snfMin !== '' && $snf < (float) $snfMin) {
                continue;
            }
            if ($snfMax !== null && $snfMax !== '' && $snf > (float) $snfMax) {
                continue;
            }

            return (int) $line['rate_paise_per_litre'];
        }

        return null;
    }
}
