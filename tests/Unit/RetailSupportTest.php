<?php

namespace Tests\Unit;

use App\Retail\Support\Aging;
use PHPUnit\Framework\TestCase;

class RetailSupportTest extends TestCase
{
    public function test_bucket_boundaries(): void
    {
        $today = '2026-12-31';
        $this->assertSame('0-30', Aging::bucket('2026-12-31', $today));
        $this->assertSame('0-30', Aging::bucket('2026-12-01', $today));   // 30 days
        $this->assertSame('31-60', Aging::bucket('2026-11-30', $today));  // 31 days
        $this->assertSame('31-60', Aging::bucket('2026-11-01', $today));  // 60 days
        $this->assertSame('61-90', Aging::bucket('2026-10-31', $today));  // 61 days
        $this->assertSame('61-90', Aging::bucket('2026-10-02', $today));  // 90 days
        $this->assertSame('90+', Aging::bucket('2026-10-01', $today));    // 91 days
        $this->assertSame('0-30', Aging::bucket('2027-01-05', $today));   // future-dated counts as fresh
    }

    public function test_summarize_groups_by_party_and_adds_opening_balance_to_oldest_bucket(): void
    {
        $rows = [
            ['party_id' => 1, 'issue_date' => '2026-12-20', 'due_paise' => 10000],
            ['party_id' => 1, 'issue_date' => '2026-09-01', 'due_paise' => 5000],
            ['party_id' => 2, 'issue_date' => '2026-11-15', 'due_paise' => 7000],
            ['party_id' => 2, 'issue_date' => '2026-11-16', 'due_paise' => 0],
        ];

        $s = Aging::summarize($rows, '2026-12-31', [1 => 2000, 3 => 900, 4 => -500]);

        $this->assertSame(['0-30' => 10000, '31-60' => 0, '61-90' => 0, '90+' => 7000, 'total' => 17000], $s[1]);
        $this->assertSame(7000, $s[2]['31-60']);
        $this->assertSame(7000, $s[2]['total']);
        $this->assertSame(900, $s[3]['90+']);
        $this->assertSame(false, isset($s[4]));
    }
}
