<?php

namespace App\Support;

class ErrorScrubber
{
    private const KEY_PATTERN = '/password|token|secret|phone|aadhaar|gstin|cookie|authorization|remember_token|api[_-]?key/i';

    private const PHONE_PATTERN = '/(\+?91[\s-]?)?[6-9]\d{9}/';

    public static function scrub(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::KEY_PATTERN, $key)) {
                $out[$key] = '[Filtered]';
                continue;
            }
            $out[$key] = is_array($value) ? self::scrub($value) : (is_string($value) ? self::cleanText($value) : $value);
        }

        return $out;
    }

    public static function cleanText(string $value): string
    {
        $value = (string) preg_replace(self::PHONE_PATTERN, '[Filtered]', $value);

        return mb_strlen($value) > 1000 ? mb_substr($value, 0, 1000) : $value;
    }

    public static function trace(array $frames): array
    {
        $out = [];
        foreach (array_slice($frames, 0, 50) as $frame) {
            $file = (string) ($frame['file'] ?? '');
            $base = base_path();
            if ($file !== '' && str_starts_with($file, $base)) {
                $file = ltrim(str_replace('\\', '/', substr($file, strlen($base))), '/');
            }
            $out[] = [
                'file' => $file,
                'line' => (int) ($frame['line'] ?? 0),
                'function' => (string) ($frame['function'] ?? ''),
            ];
        }

        return $out;
    }
}
