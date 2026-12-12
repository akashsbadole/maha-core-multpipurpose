<?php

namespace App\Pharmacy\Support;

use InvalidArgumentException;

/** First-expiry-first-out: sell from the batch that expires soonest, skipping expired and empty batches. */
final class FefoAllocator
{
    /**
     * @param  array<int, array{id:int, expiry:string, stock:int, mrp_paise:int}>  $batches
     * @return array{allocations: array<int, array{batch_id:int, qty:int, mrp_paise:int}>, short:int}
     */
    public static function allocate(int $qty, array $batches, string $today): array
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }

        usort($batches, static fn (array $a, array $b) => [$a['expiry'], $a['id']] <=> [$b['expiry'], $b['id']]);

        $remaining = $qty;
        $allocations = [];

        foreach ($batches as $b) {
            if ($remaining <= 0) {
                break;
            }
            if ($b['stock'] <= 0 || $b['expiry'] < $today) {
                continue;
            }
            $take = min($remaining, $b['stock']);
            $allocations[] = ['batch_id' => $b['id'], 'qty' => $take, 'mrp_paise' => $b['mrp_paise']];
            $remaining -= $take;
        }

        return ['allocations' => $allocations, 'short' => $remaining];
    }
}
