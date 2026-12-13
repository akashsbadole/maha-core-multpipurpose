<?php

namespace App\Broker\Support;

use App\Support\Phone;

/** Pure duplicate detection over already-normalized phone strings. */
final class DuplicatePhone
{
    /** @param array<int,string|null> $existingPhones */
    public static function isDuplicate(?string $phone, array $existingPhones): bool
    {
        $normalized = Phone::normalize($phone);
        if ($normalized === null) {
            return false;
        }
        foreach ($existingPhones as $existing) {
            if (Phone::normalize($existing) === $normalized) {
                return true;
            }
        }

        return false;
    }
}
