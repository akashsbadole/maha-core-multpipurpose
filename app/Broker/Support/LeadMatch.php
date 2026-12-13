<?php

namespace App\Broker\Support;

/** Pure lead↔property matching. Null lead/property attributes are "don't care". */
final class LeadMatch
{
    /**
     * @param  array<string,mixed>  $lead
     * @param  array<string,mixed>  $property
     */
    public static function fits(array $lead, array $property): bool
    {
        $price = isset($property['price_paise']) ? (int) $property['price_paise'] : null;
        $min = $lead['budget_min_paise'] ?? null;
        $max = $lead['budget_max_paise'] ?? null;
        if ($price !== null) {
            if ($min !== null && $min !== '' && $price < (int) $min) {
                return false;
            }
            if ($max !== null && $max !== '' && $price > (int) $max) {
                return false;
            }
        }

        $leadLocality = trim((string) ($lead['locality'] ?? ''));
        $propLocality = trim((string) ($property['locality'] ?? ''));
        if ($leadLocality !== '' && $propLocality !== '' && strcasecmp($leadLocality, $propLocality) !== 0) {
            return false;
        }

        $leadBhk = trim((string) ($lead['bhk'] ?? ''));
        $propBhk = trim((string) ($property['bhk'] ?? ''));
        if ($leadBhk !== '' && $propBhk !== '' && strcasecmp($leadBhk, $propBhk) !== 0) {
            return false;
        }

        return true;
    }
}
