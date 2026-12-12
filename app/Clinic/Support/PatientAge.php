<?php

namespace App\Clinic\Support;

use InvalidArgumentException;

/** Patients are asked "age?", so we keep a birth year and derive the age, instead of a number that goes stale. */
final class PatientAge
{
    public static function birthYearFromAge(int $age, int $currentYear): int
    {
        if ($age < 0 || $age > 120) {
            throw new InvalidArgumentException('Age must be between 0 and 120.');
        }

        return $currentYear - $age;
    }

    public static function ageFromBirthYear(?int $birthYear, int $currentYear): ?int
    {
        if ($birthYear === null) {
            return null;
        }

        return max(0, $currentYear - $birthYear);
    }
}
