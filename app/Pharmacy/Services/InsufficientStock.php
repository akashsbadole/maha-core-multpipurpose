<?php

namespace App\Pharmacy\Services;

use RuntimeException;

class InsufficientStock extends RuntimeException
{
    public function __construct(public readonly string $productName, public readonly int $available)
    {
        parent::__construct("Insufficient stock for {$productName}: {$available} available.");
    }
}
