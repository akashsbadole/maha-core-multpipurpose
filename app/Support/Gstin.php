<?php

namespace App\Support;

/** GSTIN format + checksum validation (offline; it cannot tell whether the number is actually registered). */
final class Gstin
{
    private const CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function normalize(?string $value): ?string
    {
        $v = strtoupper(preg_replace('/\s+/', '', (string) $value) ?? '');

        return $v === '' ? null : $v;
    }

    public static function isValid(?string $gstin): bool
    {
        $g = self::normalize($gstin);

        if ($g === null || ! preg_match('/^\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $g)) {
            return false;
        }

        return self::checkChar(substr($g, 0, 14)) === $g[14];
    }

    /** Two-digit state code, e.g. "27" for Maharashtra. */
    public static function stateCode(string $gstin): string
    {
        return substr($gstin, 0, 2);
    }

    private static function checkChar(string $first14): string
    {
        $sum = 0;
        for ($i = 0; $i < 14; $i++) {
            $value = strpos(self::CHARS, $first14[$i]);
            $product = $value * ($i % 2 === 0 ? 1 : 2);
            $sum += intdiv($product, 36) + ($product % 36);
        }

        return self::CHARS[(36 - ($sum % 36)) % 36];
    }
}
