<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Pure invoice maths in integer paise. By default GST is exclusive (added on top of the rate).
 * With $taxInclusive = true the rate is an MRP that already contains GST (medicines, packaged goods):
 * the line total is exactly qty x rate and the tax is carved out of it.
 * Intra-state (Maharashtra) supply: tax is shown split equally as CGST + SGST.
 */
final class InvoiceCalculator
{
    /** Allowed GST slabs (percent). Strings so they work with the `in:` validation rule. */
    public const ALLOWED_GST = ['0', '0.25', '3', '5', '12', '18', '28'];

    /**
     * @param  array<int, array{description:mixed, qty:mixed, rate:mixed, gst_rate:mixed}>  $lines
     * @return array{lines: array<int, array<string, mixed>>, subtotal_paise:int, tax_paise:int, total_paise:int}
     */
    public static function calculate(array $lines, bool $taxInclusive = false): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('At least one line is required.');
        }

        $allowed = array_map('floatval', self::ALLOWED_GST);
        $out = [];
        $subtotal = 0;
        $tax = 0;

        foreach (array_values($lines) as $i => $line) {
            $n = $i + 1;
            $description = trim((string) ($line['description'] ?? ''));
            $qty = (float) str_replace(',', '', (string) ($line['qty'] ?? 0));
            $ratePaise = Money::toPaise($line['rate'] ?? 0);
            $gst = (float) ($line['gst_rate'] ?? 0);

            if ($description === '') {
                throw new InvalidArgumentException("Line {$n}: description is required.");
            }
            if ($qty <= 0) {
                throw new InvalidArgumentException("Line {$n}: quantity must be greater than zero.");
            }
            if ($ratePaise < 0) {
                throw new InvalidArgumentException("Line {$n}: rate cannot be negative.");
            }
            if (! in_array($gst, $allowed, true)) {
                throw new InvalidArgumentException("Line {$n}: unsupported GST rate.");
            }

            if ($taxInclusive) {
                $gross = (int) round($qty * $ratePaise);
                $lineTax = (int) round($gross * $gst / (100 + $gst));
                $amount = $gross - $lineTax;
            } else {
                $amount = (int) round($qty * $ratePaise);
                $lineTax = (int) round($amount * $gst / 100);
            }

            $out[] = [
                'description' => $description,
                'qty' => round($qty, 3),
                'rate_paise' => $ratePaise,
                'gst_rate' => number_format($gst, 2, '.', ''),
                'amount_paise' => $amount,
                'tax_paise' => $lineTax,
            ];

            $subtotal += $amount;
            $tax += $lineTax;
        }

        return [
            'lines' => $out,
            'subtotal_paise' => $subtotal,
            'tax_paise' => $tax,
            'total_paise' => $subtotal + $tax,
        ];
    }
}
