<?php

namespace Tests\Unit;

use App\Pharmacy\Support\ExpiryDate;
use App\Pharmacy\Support\FefoAllocator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PharmacySupportTest extends TestCase
{
    public function test_expiry_end_of_month_and_label(): void
    {
        $this->assertSame('2027-08-31', ExpiryDate::endOfMonth('2027-08'));
        $this->assertSame('2028-02-29', ExpiryDate::endOfMonth('2028-02'));
        $this->assertSame('2027-02-28', ExpiryDate::endOfMonth('2027-02'));
        $this->assertSame('08/2027', ExpiryDate::label('2027-08-31'));

        $threw = false;
        try {
            ExpiryDate::endOfMonth('2027-13');
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        $this->assertTrue($threw);
    }

    public function test_expiry_status(): void
    {
        $today = '2026-12-11';
        $this->assertSame('expired', ExpiryDate::status('2026-12-10', $today));
        $this->assertSame('near', ExpiryDate::status('2026-12-11', $today));   // expires today: still sellable
        $this->assertSame('near', ExpiryDate::status('2027-03-11', $today));   // exactly 90 days
        $this->assertSame('ok', ExpiryDate::status('2027-03-12', $today));
    }

    public function test_fefo_takes_earliest_expiry_first_and_splits(): void
    {
        $batches = [
            ['id' => 3, 'expiry' => '2028-01-31', 'stock' => 50, 'mrp_paise' => 12000],
            ['id' => 1, 'expiry' => '2027-03-31', 'stock' => 4, 'mrp_paise' => 11000],
            ['id' => 2, 'expiry' => '2026-10-31', 'stock' => 9, 'mrp_paise' => 10000], // expired
            ['id' => 4, 'expiry' => '2027-01-31', 'stock' => 0, 'mrp_paise' => 10500], // empty
        ];

        $r = FefoAllocator::allocate(6, $batches, '2026-12-11');

        $this->assertSame(0, $r['short']);
        $this->assertSame([[1, 4, 11000], [3, 2, 12000]], array_map(fn ($a) => [$a['batch_id'], $a['qty'], $a['mrp_paise']], $r['allocations']));
    }

    public function test_fefo_reports_shortfall(): void
    {
        $r = FefoAllocator::allocate(10, [['id' => 1, 'expiry' => '2027-03-31', 'stock' => 4, 'mrp_paise' => 100]], '2026-12-11');
        $this->assertSame(6, $r['short']);
        $this->assertSame(4, $r['allocations'][0]['qty']);

        $r = FefoAllocator::allocate(1, [], '2026-12-11');
        $this->assertSame(1, $r['short']);
    }
}
