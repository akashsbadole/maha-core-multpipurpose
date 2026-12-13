<?php

namespace App\Coaching\Support;

use App\Support\Phone;

/** Paste-from-Excel rows: Name, GuardianPhone, Class, BatchName (tab or comma). */
final class StudentCsv
{
    /** @return array{rows: array<int,array<string,string>>, errors: array<int,string>} */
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

            if (count($parts) < 2) {
                $errors[] = $lineNo . ':bad_row';
                continue;
            }
            [$name, $phone] = [$parts[0], $parts[1]];
            if ($name === '') {
                $errors[] = $lineNo . ':bad_row';
                continue;
            }
            if ($phone !== '' && Phone::normalize($phone) === null) {
                $errors[] = $lineNo . ':bad_phone';
                continue;
            }

            $rows[] = [
                'name' => $name,
                'phone' => $phone !== '' ? Phone::normalize($phone) : null,
                'class_name' => $parts[2] ?? '',
                'batch_name' => $parts[3] ?? '',
                'line' => $lineNo,
            ];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }
}
