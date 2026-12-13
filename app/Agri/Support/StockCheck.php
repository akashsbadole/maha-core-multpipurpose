<?php

namespace App\Agri\Support;

/** Pure stock helpers (decimal quantities as strings/floats). */
final class StockCheck
{
    public static function canSell(string|float $inStock, string|float $qty): bool
    {
        return (float) $qty > 0 && (float) $inStock >= (float) $qty;
    }

    public static function afterSale(string|float $inStock, string|float $qty): string
    {
        $left = round((float) $inStock - (float) $qty, 3);

        return rtrim(rtrim(number_format(max(0.0, $left), 3, '.', ''), '0'), '.') ?: '0';
    }

    /**
     * @param  array<int,array<string,mixed>>  $products  each with expiry_on (Y-m-d|null)
     * @return array<int,array<string,mixed>> sorted expiry asc, nulls last
     */
    public static function expiryOrder(array $products): array
    {
        $products = array_values($products);
        usort($products, function ($a, $b) {
            $ea = $a['expiry_on'] ?? null;
            $eb = $b['expiry_on'] ?? null;
            if ($ea === null && $eb === null) {
                return 0;
            }
            if ($ea === null) {
                return 1;
            }
            if ($eb === null) {
                return -1;
            }

            return strcmp((string) $ea, (string) $eb);
        });

        return $products;
    }
}
