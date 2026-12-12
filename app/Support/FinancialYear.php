<?php

namespace App\Support;

use DateTimeInterface;

final class FinancialYear
{
    /** Indian financial year (April–March) label, e.g. 2026-12-10 => "2026-27". */
    public static function label(DateTimeInterface $date): string
    {
        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');
        $start = $month >= 4 ? $year : $year - 1;

        return sprintf('%d-%02d', $start, ($start + 1) % 100);
    }
}
