<?php

namespace App\Retail\Services;

use RuntimeException;

/** A business-rule refusal; $key maps to a translated message (retail.rule_<key>). */
class BillingRule extends RuntimeException
{
    public function __construct(public readonly string $key)
    {
        parent::__construct($key);
    }
}
