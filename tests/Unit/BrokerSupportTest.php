<?php

namespace Tests\Unit;

use App\Broker\Support\DuplicatePhone;
use App\Broker\Support\LeadMatch;
use PHPUnit\Framework\TestCase;

class BrokerSupportTest extends TestCase
{
    public function test_lead_match_null_bounds_are_open(): void
    {
        $this->assertTrue(LeadMatch::fits(['budget_min_paise' => null, 'budget_max_paise' => null], ['price_paise' => 999]));
        $this->assertFalse(LeadMatch::fits(['budget_min_paise' => 100], ['price_paise' => 50]));
    }

    public function test_duplicate_phone_normalizes(): void
    {
        $this->assertTrue(DuplicatePhone::isDuplicate('9822012345', ['+91 98220 12345']));
        $this->assertFalse(DuplicatePhone::isDuplicate('9822012345', ['9890098900']));
        $this->assertFalse(DuplicatePhone::isDuplicate('123', ['123']));
    }
}
