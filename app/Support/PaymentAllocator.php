<?php

namespace App\Support;

use InvalidArgumentException;

final class PaymentAllocator
{
    /**
     * Spread a payment across open invoices in the order given (oldest first).
     *
     * @param  array<int,int>  $dueByInvoiceId  invoice id => outstanding paise, in allocation order
     * @return array{allocations: array<int,int>, unallocated_paise:int}
     */
    public static function allocate(int $amountPaise, array $dueByInvoiceId): array
    {
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Payment amount must be positive.');
        }

        $remaining = $amountPaise;
        $allocations = [];

        foreach ($dueByInvoiceId as $invoiceId => $due) {
            if ($remaining <= 0) {
                break;
            }
            if ($due <= 0) {
                continue;
            }
            $take = min($remaining, $due);
            $allocations[(int) $invoiceId] = $take;
            $remaining -= $take;
        }

        return ['allocations' => $allocations, 'unallocated_paise' => $remaining];
    }
}
