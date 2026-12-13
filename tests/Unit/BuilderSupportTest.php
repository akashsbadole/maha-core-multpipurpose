<?php

namespace Tests\Unit;

use App\Builder\Support\BudgetReport;
use App\Builder\Support\Wage;
use PHPUnit\Framework\TestCase;

class BuilderSupportTest extends TestCase
{
    public function test_wage_amount(): void
    {
        $this->assertSame(80000, Wage::amount(1, 80000));
        $this->assertSame(50000, Wage::amount(10, 5000));
        $this->assertSame(750, Wage::amount(1.5, 500));
    }

    public function test_budget_report_rows(): void
    {
        $rows = BudgetReport::rows(['material' => 1000], ['material' => 400], ['material', 'labour']);
        $this->assertSame(600, $rows[0]['variance_paise']);
        $this->assertSame(0, $rows[1]['actual_paise']);
    }
}
