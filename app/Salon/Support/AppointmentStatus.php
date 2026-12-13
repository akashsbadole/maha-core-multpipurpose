<?php

namespace App\Salon\Support;

final class AppointmentStatus
{
    public const BOOKED = 'booked';
    public const WAITING = 'waiting';
    public const IN_CHAIR = 'in_chair';
    public const DONE = 'done';
    public const NO_SHOW = 'no_show';
    public const CANCELLED = 'cancelled';

    public const ALL = [self::BOOKED, self::WAITING, self::IN_CHAIR, self::DONE, self::NO_SHOW, self::CANCELLED];

    /** Manual status changes only (done is reached by completing/billing). */
    private const TRANSITIONS = [
        self::BOOKED => [self::WAITING, self::IN_CHAIR, self::CANCELLED, self::NO_SHOW],
        self::WAITING => [self::IN_CHAIR, self::CANCELLED, self::NO_SHOW],
        self::IN_CHAIR => [self::CANCELLED],
        self::DONE => [],
        self::CANCELLED => [],
        self::NO_SHOW => [],
    ];

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** Statuses in which an appointment can still be completed and billed. */
    public static function canComplete(string $status): bool
    {
        return in_array($status, [self::BOOKED, self::WAITING, self::IN_CHAIR], true);
    }
}
