<?php

namespace Tests\Unit;

use App\Support\DateInput;
use App\Support\FinancialYear;
use App\Support\Gstin;
use App\Support\InvoiceCalculator;
use App\Support\Ledger;
use App\Support\Money;
use App\Support\PaymentAllocator;
use App\Support\Phone;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_money_conversions(): void
    {
        $this->assertSame(199900, Money::toPaise('1,999.00'));
        $this->assertSame(1999, Money::toPaise(19.99));
        $this->assertSame(0, Money::toPaise('abc'));
        $this->assertSame('1250.50', Money::rupees(125050));
        $this->assertSame('-0.05', Money::rupees(-5));
    }

    public function test_indian_grouping(): void
    {
        $this->assertSame('₹0.00', Money::inr(0));
        $this->assertSame('₹999.99', Money::inr(99999));
        $this->assertSame('₹1,000.00', Money::inr(100000));
        $this->assertSame('₹1,23,456.78', Money::inr(12345678));
        $this->assertSame('₹1,23,45,678.00', Money::inr(1234567800));
        $this->assertSame('-₹1,500.00', Money::inr(-150000));
    }

    public function test_indian_grouping_single_decimal(): void
    {
        $this->assertSame('₹0.0', Money::inr1(0));
        $this->assertSame('₹999.9', Money::inr1(99999));
        $this->assertSame('₹1,000.0', Money::inr1(100000));
        $this->assertSame('₹1,23,456.7', Money::inr1(12345678));
        $this->assertSame('₹1,23,45,678.0', Money::inr1(1234567800));
        $this->assertSame('-₹1,500.0', Money::inr1(-150000));
    }

    public function test_phone_normalisation(): void
    {
        $this->assertSame('919876543210', Phone::normalize('98765 43210'));
        $this->assertSame('919876543210', Phone::normalize('+91 98765-43210'));
        $this->assertSame('919876543210', Phone::normalize('09876543210'));
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize('5876543210'));
        $this->assertNull(Phone::normalize(null));
        $this->assertNull(Phone::normalize(''));
    }

    public function test_gstin_validation(): void
    {
        $this->assertTrue(Gstin::isValid('27AAPFU0939F1ZV'));
        $this->assertTrue(Gstin::isValid(' 27aapfu0939f1zv '));
        $this->assertSame(false, Gstin::isValid('27AAPFU0939F1ZX'));   // wrong check character
        $this->assertSame(false, Gstin::isValid('27AAPFU0939F1Z'));    // too short
        $this->assertSame(false, Gstin::isValid('ABAAPFU0939F1ZV'));   // state code must be digits
        $this->assertSame(false, Gstin::isValid(''));
        $this->assertSame(false, Gstin::isValid(null));
        $this->assertNull(Gstin::normalize('   '));
        $this->assertSame('27', Gstin::stateCode('27AAPFU0939F1ZV'));
    }

    public function test_date_input_falls_back_to_today_for_bad_or_future_dates(): void
    {
        $today = '2026-12-12';
        $this->assertSame('2026-12-01', DateInput::pastOrToday('2026-12-01', $today));
        $this->assertSame($today, DateInput::pastOrToday($today, $today));
        $this->assertSame($today, DateInput::pastOrToday('2026-12-13', $today));   // future
        $this->assertSame($today, DateInput::pastOrToday('2026-02-30', $today));   // not a real date
        $this->assertSame($today, DateInput::pastOrToday('12/12/2026', $today));
        $this->assertSame($today, DateInput::pastOrToday(null, $today));
        $this->assertSame($today, DateInput::pastOrToday('', $today));
    }

    public function test_financial_year(): void
    {
        $this->assertSame('2026-27', FinancialYear::label(new DateTimeImmutable('2026-04-01')));
        $this->assertSame('2025-26', FinancialYear::label(new DateTimeImmutable('2026-03-31')));
        $this->assertSame('2026-27', FinancialYear::label(new DateTimeImmutable('2026-12-10')));
        $this->assertSame('2099-00', FinancialYear::label(new DateTimeImmutable('2099-05-05')));
    }

    public function test_invoice_calculation(): void
    {
        $r = InvoiceCalculator::calculate([
            ['description' => 'Rice 25kg', 'qty' => '2', 'rate' => '1250.50', 'gst_rate' => '5'],
            ['description' => 'Oil', 'qty' => '1.5', 'rate' => '200', 'gst_rate' => '12'],
        ]);

        $this->assertSame(250100, $r['lines'][0]['amount_paise']);
        $this->assertSame(12505, $r['lines'][0]['tax_paise']);
        $this->assertSame(30000, $r['lines'][1]['amount_paise']);
        $this->assertSame(3600, $r['lines'][1]['tax_paise']);
        $this->assertSame(280100, $r['subtotal_paise']);
        $this->assertSame(16105, $r['tax_paise']);
        $this->assertSame(296205, $r['total_paise']);
        $this->assertSame('5.00', $r['lines'][0]['gst_rate']);
    }

    public function test_tax_inclusive_calculation_keeps_mrp_total_exact(): void
    {
        $r = InvoiceCalculator::calculate([
            ['description' => 'Strip A', 'qty' => '3', 'rate' => '100', 'gst_rate' => '12'],
            ['description' => 'Bottle B', 'qty' => '1', 'rate' => '45.50', 'gst_rate' => '5'],
            ['description' => 'Exempt C', 'qty' => '2', 'rate' => '10', 'gst_rate' => '0'],
        ], true);

        $this->assertSame(3214, $r['lines'][0]['tax_paise']);
        $this->assertSame(26786, $r['lines'][0]['amount_paise']);
        $this->assertSame(217, $r['lines'][1]['tax_paise']);
        $this->assertSame(0, $r['lines'][2]['tax_paise']);
        $this->assertSame(30000 + 4550 + 2000, $r['total_paise']);
        $this->assertSame($r['total_paise'], $r['subtotal_paise'] + $r['tax_paise']);
    }

    public function test_invoice_tax_components_follow_supply_type(): void
    {
        $line = [['description' => 'Driving lesson', 'qty' => 1, 'rate' => '100', 'gst_rate' => '18', 'hsn_sac_code' => '999799']];

        $intraState = InvoiceCalculator::calculate($line);
        $this->assertSame(1800, $intraState['tax_paise']);
        $this->assertSame(900, $intraState['cgst_paise']);
        $this->assertSame(900, $intraState['sgst_paise']);
        $this->assertSame(0, $intraState['igst_paise']);

        $interState = InvoiceCalculator::calculate($line, false, 'inter_state');
        $this->assertSame(1800, $interState['tax_paise']);
        $this->assertSame(0, $interState['cgst_paise']);
        $this->assertSame(0, $interState['sgst_paise']);
        $this->assertSame(1800, $interState['igst_paise']);
    }

    public function test_invoice_calculation_rejects_bad_input(): void
    {
        foreach ([
            [],
            [['description' => '', 'qty' => 1, 'rate' => 10, 'gst_rate' => '0']],
            [['description' => 'x', 'qty' => 0, 'rate' => 10, 'gst_rate' => '0']],
            [['description' => 'x', 'qty' => 1, 'rate' => -1, 'gst_rate' => '0']],
            [['description' => 'x', 'qty' => 1, 'rate' => 10, 'gst_rate' => '7']],
        ] as $bad) {
            $threw = false;
            try {
                InvoiceCalculator::calculate($bad);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw);
        }
    }

    public function test_payment_allocation_is_fifo_and_keeps_advance(): void
    {
        $r = PaymentAllocator::allocate(15000, [10 => 10000, 11 => 8000, 12 => 5000]);
        $this->assertSame([10 => 10000, 11 => 5000], $r['allocations']);
        $this->assertSame(0, $r['unallocated_paise']);

        $r = PaymentAllocator::allocate(30000, [10 => 10000, 11 => 8000]);
        $this->assertSame([10 => 10000, 11 => 8000], $r['allocations']);
        $this->assertSame(12000, $r['unallocated_paise']);

        $r = PaymentAllocator::allocate(500, []);
        $this->assertSame([], $r['allocations']);
        $this->assertSame(500, $r['unallocated_paise']);
    }

    public function test_ledger_running_balance(): void
    {
        $s = Ledger::statement(50000, [
            ['date' => '2026-05-10', 'kind' => 'payment', 'id' => 1, 'label' => 'UPI', 'amount_paise' => 20000],
            ['date' => '2026-05-10', 'kind' => 'invoice', 'id' => 7, 'label' => 'INV/1', 'amount_paise' => 100000],
            ['date' => '2026-05-01', 'kind' => 'invoice', 'id' => 6, 'label' => 'INV/0', 'amount_paise' => 30000],
        ]);

        $this->assertSame(['opening', 'invoice', 'invoice', 'payment'], array_column($s['rows'], 'kind'));
        $this->assertSame([50000, 80000, 180000, 160000], array_column($s['rows'], 'balance_paise'));
        $this->assertSame(160000, $s['closing_paise']);
    }
}
