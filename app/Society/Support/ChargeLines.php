<?php

namespace App\Society\Support;

use App\Support\Money;
use InvalidArgumentException;

/** Turns a society's active charge heads into invoice lines for one flat. */
final class ChargeLines
{
    /**
     * @param  array<int, array{name:string, calc_type:string, amount_paise:int, gst_rate:string|float}>  $heads
     * @return array{lines: array<int, array<string,mixed>>, skipped_heads: array<int,string>}
     */
    public static function build(array $heads, ?float $areaSqft, string $periodLabel): array
    {
        $lines = [];
        $skipped = [];

        foreach ($heads as $head) {
            $description = $head['name'] . ' — ' . $periodLabel;

            if ($head['calc_type'] === 'fixed') {
                $qty = 1;
            } elseif ($head['calc_type'] === 'per_sqft') {
                if ($areaSqft === null || $areaSqft <= 0) {
                    $skipped[] = $head['name'];
                    continue;
                }
                $qty = $areaSqft;
            } else {
                throw new InvalidArgumentException('Unknown calc_type: ' . $head['calc_type']);
            }

            $lines[] = [
                'description' => $description,
                'qty' => $qty,
                'rate' => Money::rupees((int) $head['amount_paise']),
                'gst_rate' => (string) $head['gst_rate'],
            ];
        }

        return ['lines' => $lines, 'skipped_heads' => $skipped];
    }
}
