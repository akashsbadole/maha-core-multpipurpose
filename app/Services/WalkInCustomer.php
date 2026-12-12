<?php

namespace App\Services;

use App\Models\Party;

/** The one shared customer used for anonymous counter sales (same record across all modules). */
final class WalkInCustomer
{
    public const NAME = 'रोख ग्राहक (Walk-in)';

    public static function get(): Party
    {
        return Party::firstOrCreate(['name' => self::NAME]);
    }
}
