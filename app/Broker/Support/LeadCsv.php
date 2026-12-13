<?php

namespace App\Broker\Support;

use App\Support\Phone;

/** Paste-from-Excel lead rows: Name, Phone, Intent, BudgetMax, Locality, BHK, Source. */
final class LeadCsv
{
    /** @return array{rows: array<int,array<string,string>>, errors: array<int,string>} errors as "line:code" */
    public static function parse(string $text): array
    {
        $rows = [];
        $errors = [];
        $lineNo = 0;

        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
            $lineNo++;
            if (trim($line) === '') {
                continue;
            }
            $parts = str_contains($line, "\t") ? explode("\t", $line) : str_getcsv($line);
            $parts = array_map(fn ($p) => trim((string) $p), $parts);

            if (count($parts) < 2 || $parts[0] === '' || Phone::normalize($parts[1]) === null) {
                $errors[] = $lineNo . ':bad_row';
                continue;
            }

            $intent = strtolower($parts[2] ?? 'buy');
            if (! in_array($intent, ['buy', 'rent'], true)) {
                $intent = 'buy';
            }

            $rows[] = [
                'name' => $parts[0],
                'phone' => Phone::normalize($parts[1]),
                'intent' => $intent,
                'budget_max' => $parts[3] ?? '',
                'locality' => $parts[4] ?? '',
                'bhk' => $parts[5] ?? '',
                'source' => $parts[6] ?? '',
                'line' => $lineNo,
            ];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }
}
