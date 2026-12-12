<?php

namespace App\Pharmacy\Support;

use DateTimeImmutable;
use InvalidArgumentException;

/** Medicine expiry is printed as month/year; stock is sellable through the last day of that month. */
final class ExpiryDate
{
    public const NEAR_DAYS = 90;

    /** "2027-08" => "2027-08-31". */
    public static function endOfMonth(string $yearMonth): string
    {
        if (! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $yearMonth)) {
            throw new InvalidArgumentException('Expiry must look like 2027-08.');
        }

        return (new DateTimeImmutable($yearMonth . '-01'))->format('Y-m-t');
    }

    /** "2027-08-31" => "08/2027". */
    public static function label(string $date): string
    {
        return (new DateTimeImmutable($date))->format('m/Y');
    }

    /** @return 'expired'|'near'|'ok' */
    public static function status(string $expiry, string $today, int $nearDays = self::NEAR_DAYS): string
    {
        if ($expiry < $today) {
            return 'expired';
        }

        $limit = (new DateTimeImmutable($today))->modify("+{$nearDays} days")->format('Y-m-d');

        return $expiry <= $limit ? 'near' : 'ok';
    }
}
