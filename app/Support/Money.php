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

        return $sign.intdiv($p, 100).'.'.str_pad((string) ($p % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Indian-English amount in words, e.g. 400000 => "Four Thousand Rupees Only". */
    public static function inWords(int $paise): string
    {
        if ($paise === 0) {
            return 'Zero Rupees Only';
        }

        $neg = $paise < 0;
        $p = abs($paise);
        $rupees = intdiv($p, 100);
        $ps = $p % 100;

        $words = self::numberToWords($rupees);
        $words = $words ? trim($words).' Rupees' : 'Rupees';

        if ($ps > 0) {
            $words .= ' and '.self::numberToWords($ps).' Paise';
        }

        $words .= ' Only';

        return $neg ? 'Minus '.$words : $words;
    }

    /** Convert a non-negative integer (0-99,99,99,999) to Indian-English words. */
    private static function numberToWords(int $num): string
    {
        if ($num === 0) {
            return '';
        }

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $under100 = function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }

            return $tens[(int) ($n / 10)].($n % 10 ? ' '.$ones[$n % 10] : '');
        };

        $under1000 = function (int $n) use ($ones, $under100): string {
            $out = '';
            if ($n >= 100) {
                $out .= $ones[(int) ($n / 100)].' Hundred';
                $n %= 100;
                if ($n > 0) {
                    $out .= ' and ';
                }
            }
            if ($n > 0) {
                $out .= $under100($n);
            }

            return $out;
        };

        $parts = [];

        if ($num >= 10000000) {
            $parts[] = $under1000((int) ($num / 10000000)).' Crore';
            $num %= 10000000;
        }
        if ($num >= 100000) {
            $parts[] = $under1000((int) ($num / 100000)).' Lakh';
            $num %= 100000;
        }
        if ($num >= 1000) {
            $parts[] = $under1000((int) ($num / 1000)).' Thousand';
            $num %= 1000;
        }
        if ($num > 0) {
            $parts[] = $under1000($num);
        }

        return implode(' ', $parts);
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
            $rupees = $rest.','.$last3;
        }

        return ($neg ? '-' : '').'₹'.$rupees.'.'.$ps;
    }

    /** Indian digit grouping with rupee sign and single decimal, e.g. 12345678 => "₹1,23,456.7". */
    public static function inr1(int $paise): string
    {
        $neg = $paise < 0;
        $p = abs($paise);
        $rupees = (string) intdiv($p, 100);
        $ps = str_pad((string) (intdiv($p % 100, 10)), 1, '0', STR_PAD_LEFT);

        if (strlen($rupees) > 3) {
            $last3 = substr($rupees, -3);
            $rest = substr($rupees, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $rupees = $rest.','.$last3;
        }

        return ($neg ? '-' : '').'₹'.$rupees.'.'.$ps;
    }
}
