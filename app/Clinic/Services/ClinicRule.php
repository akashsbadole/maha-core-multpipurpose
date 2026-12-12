<?php

namespace App\Clinic\Services;

use RuntimeException;

/** A business-rule refusal; $key maps to a translated message (clinic.rule_<key>). */
class ClinicRule extends RuntimeException
{
    public function __construct(public readonly string $key)
    {
        parent::__construct($key);
    }
}
