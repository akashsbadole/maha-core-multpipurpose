<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Email
{
    /** Normalise an optional e-mail address so lookups and unique checks stay consistent. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = Str::lower(trim($value));

        return $value === '' ? null : $value;
    }
}
