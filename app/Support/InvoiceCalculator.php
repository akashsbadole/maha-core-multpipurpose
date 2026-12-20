<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Pure invoice maths in integer paise. By default GST is exclusive (added on top of the rate).
 * With $taxInclusive = true the rate is an MRP that already contains GST (medicines, packaged goods):
 * the line total is exactly qty x rate and the tax is carved out of it.
 * Intra-state supply is split between CGST and SGST; inter-state supply uses IGST.
 */
final class InvoiceCalculator
{
    /** Allowed GST slabs (percent). Strings so they work with the `in:` validation rule. */
    public const ALLOWED_GST = ['0', '0.25', '3', '5', '12', '18', '28'];

    /**
     * @param  array<int, array{description:mixed, qty:mixed, unit?:mixed, rate:mixed, mrp_paise?:mixed, gst_rate:mixed, hsn_sac_code?:mixed}>  $lines
     * @return array{lines: array<int, array<string, mixed>>, subtotal_paise:int, tax_paise:int, cgst_paise:int, sgst_paise:int, igst_paise:int, total_paise:int}
     */
    public static function calculate(array $lines, bool $taxInclusive = false, string $supplyType = 'intra_state'): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('At least one line is required.');
        }
        if (! in_array($supplyType, ['intra_state', 'inter_state'], true)) {
            throw new InvalidArgumentException('Unknown GST supply type.');
        }

        $allowed = array_map('floatval', self::ALLOWED_GST);
        $out = [];
        $subtotal = 0;
        $tax = 0;
        $cgstTotal = 0;
        $sgstTotal = 0;
        $igstTotal = 0;

        foreach (array_values($lines) as $i => $line) {
            $n = $i + 1;
            $description = trim((string) ($line['description'] ?? ''));
            $qty = (float) str_replace(',', '', (string) ($line['qty'] ?? 0));
            $unit = trim((string) ($line['unit'] ?? 'Nos'));
            $ratePaise = Money::toPaise($line['rate'] ?? 0);
            $mrpRaw = $line['mrp'] ?? $line['mrp_paise'] ?? null;
            if ($mrpRaw === null || $mrpRaw === '') {
                $mrpPaise = $ratePaise;
            } elseif (is_int($mrpRaw)) {
                $mrpPaise = $mrpRaw;
            } else {
                $mrpPaise = Money::toPaise($mrpRaw);
            }
            $gst = (float) ($line['gst_rate'] ?? 0);
            $hsnSacCode = trim((string) ($line['hsn_sac_code'] ?? ''));

            if ($description === '') {
                throw new InvalidArgumentException("Line {$n}: description is required.");
            }
            if ($qty <= 0) {
                throw new InvalidArgumentException("Line {$n}: quantity must be greater than zero.");
            }
            if ($ratePaise < 0) {
                throw new InvalidArgumentException("Line {$n}: rate cannot be negative.");
            }
            if ($mrpPaise < 0) {
                throw new InvalidArgumentException("Line {$n}: MRP cannot be negative.");
            }
            if (! in_array($gst, $allowed, true)) {
                throw new InvalidArgumentException("Line {$n}: unsupported GST rate.");
            }
            if ($hsnSacCode !== '' && ! preg_match('/^\d{4}(?:\d{2}){0,2}$/', $hsnSacCode)) {
                throw new InvalidArgumentException("Line {$n}: HSN/SAC code must contain 4, 6, or 8 digits.");
            }

            if ($taxInclusive) {
                $gross = (int) round($qty * $ratePaise);
                $lineTax = (int) round($gross * $gst / (100 + $gst));
                $amount = $gross - $lineTax;
            } else {
                $amount = (int) round($qty * $ratePaise);
                $lineTax = (int) round($amount * $gst / 100);
            }
            $cgst = $supplyType === 'intra_state' ? intdiv($lineTax, 2) : 0;
            $sgst = $supplyType === 'intra_state' ? $lineTax - $cgst : 0;
            $igst = $supplyType === 'inter_state' ? $lineTax : 0;

            $out[] = [
                'description' => $description,
                'hsn_sac_code' => $hsnSacCode !== '' ? $hsnSacCode : null,
                'qty' => round($qty, 3),
                'unit' => $unit,
                'rate_paise' => $ratePaise,
                'mrp_paise' => $mrpPaise,
                'gst_rate' => number_format($gst, 2, '.', ''),
                'amount_paise' => $amount,
                'tax_paise' => $lineTax,
                'cgst_paise' => $cgst,
                'sgst_paise' => $sgst,
                'igst_paise' => $igst,
            ];

            $subtotal += $amount;
            $tax += $lineTax;
            $cgstTotal += $cgst;
            $sgstTotal += $sgst;
            $igstTotal += $igst;
        }

        return [
            'lines' => $out,
            'subtotal_paise' => $subtotal,
            'tax_paise' => $tax,
            'cgst_paise' => $cgstTotal,
            'sgst_paise' => $sgstTotal,
            'igst_paise' => $igstTotal,
            'total_paise' => $subtotal + $tax,
        ];
    }
}
