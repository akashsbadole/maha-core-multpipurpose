<?php

namespace App\Salon\Services;

use RuntimeException;

/** A business-rule refusal; $key maps to a translated message (salon.rule_<key>). */
class SalonRule extends RuntimeException
{
    public function __construct(public readonly string $key)
    {
        parent::__construct($key);
    }
}
