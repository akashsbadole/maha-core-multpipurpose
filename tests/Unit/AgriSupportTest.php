<?php

namespace Tests\Unit;

use App\Agri\Support\SeasonRecovery;
use App\Agri\Support\StockCheck;
use PHPUnit\Framework\TestCase;

class AgriSupportTest extends TestCase
{
    public function test_stock_check(): void
    {
        $this->assertTrue(StockCheck::canSell(10, 10));
        $this->assertFalse(StockCheck::canSell(10, 11));
        $this->assertSame('6.5', StockCheck::afterSale(10, 3.5));
    }

    public function test_expiry_order_nulls_last(): void
    {
        $sorted = StockCheck::expiryOrder([
            ['expiry_on' => null], ['expiry_on' => '2027-01-01'], ['expiry_on' => '2026-01-01'],
        ]);
        $this->assertSame('2026-01-01', $sorted[0]['expiry_on']);
        $this->assertNull($sorted[2]['expiry_on']);
    }

    public function test_recovery_pct(): void
    {
        $this->assertSame(50.0, SeasonRecovery::recoveryPct(200000, 100000));
        $this->assertSame(0.0, SeasonRecovery::recoveryPct(0, 0));
    }
}
