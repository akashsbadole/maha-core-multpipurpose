<?php

namespace App\Support;

/**
 * All money is stored as integer paise. Never use floats for balances.
 */
final class Money
{
    /** Convert a rupee amount (string/float/int, e.g. "1,250.50") to integer paise. */
    public static function toPaise(string|int|float|null $rupees): int
    {
        $clean = str_replace(',', '', trim((string) ($rupees ?? '0')));
        if ($clean === '' || ! is_numeric($clean)) {
            return 0;
        }

        return (int) round(((float) $clean) * 100);
    }

    /** Plain decimal string for form fields, e.g. 125050 => "1250.50". */
    public static function rupees(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $p = abs($paise);

        return $sign . intdiv($p, 100) . '.' . str_pad((string) ($p % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Indian digit grouping with rupee sign, e.g. 12345678 => "₹1,23,456.78". */
    public static function inr(int $paise): string
    {
        $neg = $paise < 0;
        $p = abs($paise);
        $rupees = (string) intdiv($p, 100);
        $ps = str_pad((string) ($p % 100), 2, '0', STR_PAD_LEFT);

        if (strlen($rupees) > 3) {
            $last3 = substr($rupees, -3);
            $rest = substr($rupees, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $rupees = $rest . ',' . $last3;
        }

        return ($neg ? '-' : '') . '₹' . $rupees . '.' . $ps;
    }
}
