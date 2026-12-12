<?php

namespace Tests\Unit;

use App\Society\Support\ChargeLines;
use App\Society\Support\FlatCsv;
use App\Society\Support\Period;
use App\Support\InvoiceCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SocietySupportTest extends TestCase
{
    public function test_period_parse_and_label(): void
    {
        $this->assertSame([2026, 12], Period::parse('2026-12'));
        $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];
        $this->assertSame('Dec 2026', Period::label('2026-12', $months));

        foreach (['2026-13', '2026-00', '26-12', '2026-1', 'abc', ''] as $bad) {
            $threw = false;
            try {
                Period::parse($bad);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw);
        }
    }

    public function test_charge_lines_fixed_and_per_sqft(): void
    {
        $heads = [
            ['name' => 'Maintenance', 'calc_type' => 'per_sqft', 'amount_paise' => 350, 'gst_rate' => '0.00'],
            ['name' => 'Sinking fund', 'calc_type' => 'fixed', 'amount_paise' => 50000, 'gst_rate' => '0.00'],
        ];

        $r = ChargeLines::build($heads, 850.0, 'Dec 2026');
        $this->assertSame([], $r['skipped_heads']);
        $this->assertSame('Maintenance — Dec 2026', $r['lines'][0]['description']);
        $this->assertSame('3.50', $r['lines'][0]['rate']);

        // Feeds straight into the invoice calculator: 850 x 3.50 = 2975.00, plus 500.00 fixed
        $calc = InvoiceCalculator::calculate($r['lines']);
        $this->assertSame(297500, $calc['lines'][0]['amount_paise']);
        $this->assertSame(347500, $calc['total_paise']);

        $noArea = ChargeLines::build($heads, null, 'Dec 2026');
        $this->assertSame(['Maintenance'], $noArea['skipped_heads']);
        $this->assertSame(1, count($noArea['lines']));
    }

    public function test_charge_lines_rejects_unknown_type(): void
    {
        $threw = false;
        try {
            ChargeLines::build([['name' => 'X', 'calc_type' => 'weird', 'amount_paise' => 1, 'gst_rate' => '0']], 1.0, 'p');
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        $this->assertTrue($threw);
    }

    public function test_flat_csv_parses_comma_and_tab_rows(): void
    {
        $text = "Flat,Name,Mobile,Area\n"
            . "# comment line\n"
            . "a-101, Suresh Patil, 98220 12345, 850\n"
            . "B/202\tMeera Joshi\t+91 98900-12345\t1,050.5\n"
            . "303,,,\n";

        $r = FlatCsv::parse($text);

        $this->assertSame([], $r['errors']);
        $this->assertSame(3, count($r['rows']));
        $this->assertSame(['A', '101', 'Suresh Patil', '919822012345', 850.0], [
            $r['rows'][0]['wing'], $r['rows'][0]['number'], $r['rows'][0]['name'], $r['rows'][0]['phone'], $r['rows'][0]['area'],
        ]);
        $this->assertSame(['B', '202', 1050.5], [$r['rows'][1]['wing'], $r['rows'][1]['number'], $r['rows'][1]['area']]);
        $this->assertSame(['', '303', null, null, null], [
            $r['rows'][2]['wing'], $r['rows'][2]['number'], $r['rows'][2]['name'], $r['rows'][2]['phone'], $r['rows'][2]['area'],
        ]);
    }

    public function test_flat_csv_reports_errors_with_line_numbers(): void
    {
        $text = "A-101, Ram, 98220 12345, 800\n"
            . "!!, Sita, 98220 12346, 800\n"
            . "A-101, Dup, 98220 12347, 800\n"
            . "A-102, Gita, 12345, 800\n"
            . "A-103, Hari, 98220 12348, abc\n";

        $r = FlatCsv::parse($text);

        $this->assertSame(1, count($r['rows']));
        $this->assertSame(
            [[2, 'flat_invalid'], [3, 'duplicate_flat'], [4, 'phone_invalid'], [5, 'area_invalid']],
            array_map(fn ($e) => [$e['line'], $e['key']], $r['errors'])
        );
    }
}
