<?php

namespace App\Society\Support;

use App\Support\Phone;

/**
 * Parses pasted rows (comma or tab separated, e.g. straight from Excel):
 *   flat, member name, mobile, area_sqft
 *   A-101, Suresh Patil, 98220 12345, 850
 */
final class FlatCsv
{
    public const MAX_ROWS = 1000;

    /**
     * @return array{rows: array<int, array<string,mixed>>, errors: array<int, array{line:int, key:string, value:string}>}
     */
    public static function parse(string $text): array
    {
        $rows = [];
        $errors = [];
        $seen = [];
        $count = 0;

        foreach (preg_split('/\R/u', $text) ?: [] as $i => $raw) {
            $lineNo = $i + 1;
            $line = trim($raw);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $cells = array_map('trim', str_getcsv($line, str_contains($line, "\t") ? "\t" : ','));

            if ($count === 0 && in_array(mb_strtolower($cells[0]), ['flat', 'flat no', 'flat number', 'flat_no'], true)) {
                continue; // header row
            }

            if (++$count > self::MAX_ROWS) {
                $errors[] = ['line' => $lineNo, 'key' => 'too_many_rows', 'value' => (string) self::MAX_ROWS];
                break;
            }

            if (! preg_match('/^(?:([A-Za-z0-9]{1,10})\s*[-\/]\s*)?([A-Za-z0-9]{1,10})$/', $cells[0], $m)) {
                $errors[] = ['line' => $lineNo, 'key' => 'flat_invalid', 'value' => $cells[0]];
                continue;
            }

            $wing = strtoupper($m[1] ?? '');
            $number = strtoupper($m[2]);
            $key = $wing . '|' . $number;

            if (isset($seen[$key])) {
                $errors[] = ['line' => $lineNo, 'key' => 'duplicate_flat', 'value' => $cells[0]];
                continue;
            }
            $seen[$key] = true;

            $name = ($cells[1] ?? '') !== '' ? mb_substr($cells[1], 0, 120) : null;

            $phone = null;
            if (($cells[2] ?? '') !== '') {
                $phone = Phone::normalize($cells[2]);
                if ($phone === null) {
                    $errors[] = ['line' => $lineNo, 'key' => 'phone_invalid', 'value' => $cells[2]];
                    continue;
                }
            }

            $area = null;
            if (($cells[3] ?? '') !== '') {
                $clean = str_replace(',', '', $cells[3]);
                if (! is_numeric($clean) || (float) $clean < 0 || (float) $clean > 99999.99) {
                    $errors[] = ['line' => $lineNo, 'key' => 'area_invalid', 'value' => $cells[3]];
                    continue;
                }
                $area = round((float) $clean, 2);
            }

            $rows[] = [
                'line' => $lineNo, 'wing' => $wing, 'number' => $number,
                'name' => $name, 'phone' => $phone, 'area' => $area,
            ];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }
}
