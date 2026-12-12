<?php

namespace App\Clinic\Support;

final class AppointmentStatus
{
    public const BOOKED = 'booked';
    public const ARRIVED = 'arrived';
    public const DONE = 'done';
    public const CANCELLED = 'cancelled';
    public const NO_SHOW = 'no_show';

    public const ALL = [self::BOOKED, self::ARRIVED, self::DONE, self::CANCELLED, self::NO_SHOW];

    private const TRANSITIONS = [
        self::BOOKED => [self::ARRIVED, self::DONE, self::CANCELLED, self::NO_SHOW],
        self::ARRIVED => [self::DONE, self::CANCELLED],
        self::DONE => [],
        self::CANCELLED => [],
        self::NO_SHOW => [],
    ];

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** Statuses in which a consultation can still be recorded. */
    public static function canConsult(string $status): bool
    {
        return in_array($status, [self::BOOKED, self::ARRIVED], true);
    }
}
