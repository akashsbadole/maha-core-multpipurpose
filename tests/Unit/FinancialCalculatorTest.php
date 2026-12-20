<?php

namespace Tests\Unit;

use App\Support\FinancialCalculator;
use App\Support\InvoiceCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class FinancialCalculatorTest extends TestCase
{
    public function test_emi_zero_rate(): void
    {
        $r = FinancialCalculator::emi(120000, 0, 12);

        $this->assertSame(1000000, $r['emi_paise']);        // ₹10,000 per month
        $this->assertSame(0, $r['total_interest_paise']);
        $this->assertSame(12000000, $r['total_amount_paise']); // ₹1,20,000
        $this->assertSame('0.00', $r['monthly_rate_percent']);
    }

    public function test_emi_one_month_twelve_percent(): void
    {
        // P=₹1,00,000, R=12%, n=1 month
        // r = 12/1200 = 0.01, EMI = P * 0.01 * 1.01 / 0.01 = ₹1,01,000
        $r = FinancialCalculator::emi(100000, 12, 1);

        $this->assertSame(10100000, $r['emi_paise']);       // ₹1,01,000
        $this->assertSame(100000, $r['total_interest_paise']); // ₹1,000
        $this->assertSame(10100000, $r['total_amount_paise']); // ₹1,01,000
    }

    public function test_emi_reducing_balance_known_values(): void
    {
        // P=₹1,00,000, R=8.5%, n=12 months -> EMI approx ₹8,723
        $r = FinancialCalculator::emi(100000, 8.5, 12);

        $this->assertSame(872198, $r['emi_paise']);          // approx ₹8,721.98
        $this->assertGreaterThan(400000, $r['total_interest_paise']);
        $this->assertLessThan(550000, $r['total_interest_paise']);
        $this->assertSame($r['emi_paise'] * 12, $r['total_amount_paise']);
        $this->assertSame($r['total_amount_paise'] - 10000000, $r['total_interest_paise']);
    }

    public function test_emi_rejects_invalid_input(): void
    {
        foreach ([
            [0, 10, 12],      // zero principal
            [-1000, 10, 12],  // negative principal
            [100000, -1, 12], // negative rate
            [100000, 10, 0],  // zero tenure
            [100000, 10, -5], // negative tenure
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::emi(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'emi(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_simple_interest_known_values(): void
    {
        // P=₹50,000, R=10%, T=2 years -> SI = ₹10,000, Total = ₹60,000
        $r = FinancialCalculator::simpleInterest(50000, 10, 2);

        $this->assertSame(1000000, $r['interest_paise']);   // ₹10,000
        $this->assertSame(6000000, $r['total_amount_paise']); // ₹60,000
    }

    public function test_simple_interest_zero_time(): void
    {
        $r = FinancialCalculator::simpleInterest(50000, 10, 0);

        $this->assertSame(0, $r['interest_paise']);
        $this->assertSame(5000000, $r['total_amount_paise']);
    }

    public function test_compound_interest_known_values(): void
    {
        // P=₹1,00,000, R=10%, T=2 years -> A = ₹1,21,000, Interest = ₹21,000
        $r = FinancialCalculator::compoundInterest(100000, 10, 2);

        $this->assertSame(2100000, $r['interest_paise']);   // ₹21,000
        $this->assertSame(12100000, $r['total_amount_paise']); // ₹1,21,000
    }

    public function test_fd_maturity_matches_compound_interest(): void
    {
        $ci = FinancialCalculator::compoundInterest(100000, 10, 2);
        $fd = FinancialCalculator::fdMaturity(100000, 10, 2);

        $this->assertSame($ci['total_amount_paise'], $fd['maturity_paise']);
        $this->assertSame($ci['interest_paise'], $fd['interest_paise']);
    }

    public function test_rd_maturity_zero_rate(): void
    {
        // ₹5,000/month for 12 months at 0% = ₹60,000 total, no interest
        $r = FinancialCalculator::rdMaturity(5000, 0, 12);

        $this->assertSame(6000000, $r['maturity_paise']);    // ₹60,000
        $this->assertSame(6000000, $r['total_deposit_paise']);
        $this->assertSame(0, $r['interest_paise']);
    }

    public function test_rd_maturity_positive_rate(): void
    {
        // ₹5,000/month for 12 months at 6% -> maturity > total deposit
        $r = FinancialCalculator::rdMaturity(5000, 6, 12);

        $this->assertGreaterThan($r['total_deposit_paise'], $r['maturity_paise'] === 0 ? 0 : $r['maturity_paise'] - 1);
        $this->assertSame(6000000, $r['total_deposit_paise']); // ₹60,000
        $this->assertGreaterThan(0, $r['interest_paise']);
        $this->assertSame($r['total_deposit_paise'] + $r['interest_paise'], $r['maturity_paise']);
    }

    public function test_rd_rejects_invalid_input(): void
    {
        foreach ([
            [0, 6, 12],       // zero deposit
            [-5000, 6, 12],   // negative deposit
            [5000, -1, 12],   // negative rate
            [5000, 6, 0],     // zero tenure
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::rdMaturity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'rdMaturity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_gst_calculator_delegates_to_invoice_calculator(): void
    {
        $r = FinancialCalculator::gst([
            ['description' => 'Rice 25kg', 'qty' => '2', 'rate' => '1250.50', 'gst_rate' => '5'],
            ['description' => 'Oil', 'qty' => '1.5', 'rate' => '200', 'gst_rate' => '12'],
        ]);

        $this->assertSame(280100, $r['subtotal_paise']);
        $this->assertSame(16105, $r['tax_paise']);
        $this->assertSame(296205, $r['total_paise']);
        $this->assertSame(8052, $r['cgst_paise']);
        $this->assertSame(8053, $r['sgst_paise']);
        $this->assertSame(0, $r['igst_paise']);
    }

    public function test_gst_inter_state_uses_igst(): void
    {
        $r = FinancialCalculator::gst([
            ['description' => 'Driving lesson', 'qty' => 1, 'rate' => '100', 'gst_rate' => '18'],
        ], false, 'inter_state');

        $this->assertSame(1800, $r['tax_paise']);
        $this->assertSame(0, $r['cgst_paise']);
        $this->assertSame(0, $r['sgst_paise']);
        $this->assertSame(1800, $r['igst_paise']);
        $this->assertSame(11800, $r['total_paise']);
    }

    public function test_gst_rejects_empty_lines(): void
    {
        $threw = false;
        try {
            FinancialCalculator::gst([]);
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        $this->assertTrue($threw);
    }

    public function test_sip_maturity_known_values(): void
    {
        // ₹5,000/month for 10 years at 12% compounded monthly
        // FV = 5000 * [((1 + 0.01)^120 - 1) / 0.01] * (1 + 0.01)
        // (1.01)^120 ≈ 3.3004, so FV ≈ 5000 * (2.3004 / 0.01) * 1.01 ≈ 5000 * 230.04 * 1.01 ≈ 11,61,700
        $r = FinancialCalculator::sipMaturity(5000, 12, 10);

        $this->assertGreaterThan(110000000, $r['maturity_paise']);   // > ₹11,00,000
        $this->assertLessThan(125000000, $r['maturity_paise']);      // < ₹12,50,000
        $this->assertSame(60000000, $r['total_invested_paise']);     // ₹6,00,000
        $this->assertGreaterThan(0, $r['interest_paise']);
        $this->assertSame($r['total_invested_paise'] + $r['interest_paise'], $r['maturity_paise']);
    }

    public function test_sip_zero_rate(): void
    {
        // ₹10,000/month for 5 years at 0% = ₹6,00,000 total, no interest
        $r = FinancialCalculator::sipMaturity(10000, 0, 5);

        $this->assertSame(60000000, $r['maturity_paise']);   // ₹6,00,000
        $this->assertSame(60000000, $r['total_invested_paise']);
        $this->assertSame(0, $r['interest_paise']);
    }

    public function test_sip_rejects_invalid_input(): void
    {
        foreach ([
            [0, 12, 10],       // zero investment
            [-5000, 12, 10],   // negative investment
            [5000, -1, 10],    // negative rate
            [5000, 12, 0],     // zero tenure
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::sipMaturity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'sipMaturity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_ppf_maturity_known_values(): void
    {
        // ₹1,50,000/year for 15 years at 7.1% compounded annually
        // FV = 150000 * [((1.071)^15 - 1) / 0.071]
        // (1.071)^15 ≈ 2.797, so FV ≈ 150000 * (1.797 / 0.071) ≈ 150000 * 25.31 ≈ 37,96,500
        $r = FinancialCalculator::ppfMaturity(150000, 7.1, 15);

        $this->assertGreaterThan(350000000, $r['maturity_paise']);   // > ₹35,00,000
        $this->assertLessThan(420000000, $r['maturity_paise']);      // < ₹42,00,000
        $this->assertSame(225000000, $r['total_contributed_paise']); // ₹22,50,000
        $this->assertGreaterThan(0, $r['interest_paise']);
        $this->assertSame($r['total_contributed_paise'] + $r['interest_paise'], $r['maturity_paise']);
    }

    public function test_ppf_zero_rate(): void
    {
        // ₹1,00,000/year for 10 years at 0% = ₹10,00,000 total, no interest
        $r = FinancialCalculator::ppfMaturity(100000, 0, 10);

        $this->assertSame(100000000, $r['maturity_paise']);   // ₹10,00,000
        $this->assertSame(100000000, $r['total_contributed_paise']);
        $this->assertSame(0, $r['interest_paise']);
    }

    public function test_ppf_rejects_invalid_input(): void
    {
        foreach ([
            [0, 7.1, 15],        // zero contribution
            [-150000, 7.1, 15],  // negative contribution
            [150000, -1, 15],    // negative rate
            [150000, 7.1, 0],    // zero tenure
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::ppfMaturity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'ppfMaturity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_income_tax_new_regime_known_values(): void
    {
        // Income ₹10,00,000 under new regime:
        // 0-3L: 0 = 0
        // 3-6L: 3L × 5% = 15,000
        // 6-9L: 3L × 10% = 30,000
        // 9-10L: 1L × 15% = 15,000
        // Tax = 60,000, Cess = 2,400, Total = 62,400
        $r = FinancialCalculator::incomeTaxNewRegime(1000000);

        $this->assertSame(6000000, $r['tax_paise']);     // ₹60,000
        $this->assertSame(240000, $r['cess_paise']);     // ₹2,400
        $this->assertSame(6240000, $r['total_paise']);   // ₹62,400
    }

    public function test_income_tax_new_regime_zero_income(): void
    {
        $r = FinancialCalculator::incomeTaxNewRegime(0);

        $this->assertSame(0, $r['tax_paise']);
        $this->assertSame(0, $r['cess_paise']);
        $this->assertSame(0, $r['total_paise']);
        $this->assertSame([], $r['slabs']);
    }

    public function test_income_tax_new_regime_above_15l(): void
    {
        // Income ₹20,00,000 under new regime:
        // 0-3L: 0 = 0
        // 3-6L: 3L × 5% = 15,000
        // 6-9L: 3L × 10% = 30,000
        // 9-12L: 3L × 15% = 45,000
        // 12-15L: 3L × 20% = 60,000
        // >15L: 5L × 30% = 1,50,000
        // Tax = 3,00,000, Cess = 12,000, Total = 3,12,000
        $r = FinancialCalculator::incomeTaxNewRegime(2000000);

        $this->assertSame(30000000, $r['tax_paise']);    // ₹3,00,000
        $this->assertSame(1200000, $r['cess_paise']);    // ₹12,000
        $this->assertSame(31200000, $r['total_paise']);  // ₹3,12,000
    }

    public function test_income_tax_rejects_negative_income(): void
    {
        $threw = false;
        try {
            FinancialCalculator::incomeTaxNewRegime(-100000);
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        $this->assertTrue($threw);
    }

    public function test_step_up_sip_known_values(): void
    {
        // ₹5,000/month for 10 years at 12% with 10% step-up
        $r = FinancialCalculator::stepUpSipMaturity(5000, 12, 10, 10);

        $this->assertGreaterThan(120000000, $r['maturity_paise']);   // > ₹1,20,00,000
        $this->assertGreaterThan(0, $r['interest_paise']);
        $this->assertSame((int) ($r['total_invested_paise'] + $r['interest_paise']), $r['maturity_paise']);
        $this->assertCount(10, $r['yearly_breakdown']);
    }

    public function test_step_up_sip_zero_step_up(): void
    {
        // With 0% step-up, should match regular SIP
        $sip = FinancialCalculator::sipMaturity(5000, 12, 10);
        $stepUp = FinancialCalculator::stepUpSipMaturity(5000, 12, 0, 10);

        $this->assertSame($sip['maturity_paise'], $stepUp['maturity_paise']);
    }

    public function test_step_up_sip_rejects_invalid_input(): void
    {
        foreach ([
            [0, 12, 10, 10],       // zero investment
            [-5000, 12, 10, 10],   // negative investment
            [5000, -1, 10, 10],    // negative rate
            [5000, 12, -1, 10],    // negative step-up
            [5000, 12, 10, 0],     // zero tenure
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::stepUpSipMaturity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'stepUpSipMaturity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_epf_known_values(): void
    {
        // ₹50,000 basic/month for 25 years at 8.25%
        $r = FinancialCalculator::epfMaturity(50000, 8.25, 25);

        $this->assertGreaterThan(0, $r['employee_contribution_paise']);
        $this->assertGreaterThan(0, $r['employer_contribution_paise']);
        $this->assertGreaterThan(0, $r['interest_paise']);
        $this->assertSame($r['employee_contribution_paise'] + $r['employer_contribution_paise'] + $r['interest_paise'], $r['maturity_paise']);
    }

    public function test_epf_zero_rate(): void
    {
        $r = FinancialCalculator::epfMaturity(50000, 0, 25);

        $this->assertSame(0, $r['interest_paise']);
        $this->assertSame($r['employee_contribution_paise'] + $r['employer_contribution_paise'], $r['maturity_paise']);
    }

    public function test_epf_rejects_invalid_input(): void
    {
        foreach ([
            [0, 8.25, 25],         // zero basic
            [-50000, 8.25, 25],    // negative basic
            [50000, -1, 25],       // negative rate
            [50000, 8.25, 0],      // zero tenure
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::epfMaturity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'epfMaturity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_nps_known_values(): void
    {
        // ₹5,000/month for 30 years at 10%
        $r = FinancialCalculator::npsMaturity(5000, 10, 30);

        $this->assertGreaterThan(0, $r['interest_paise']);
        $this->assertSame($r['lump_sum_paise'] + $r['annuity_paise'], $r['maturity_paise']);
        $this->assertSame((int) round($r['maturity_paise'] * 0.60), $r['lump_sum_paise']);
    }

    public function test_nps_zero_rate(): void
    {
        $r = FinancialCalculator::npsMaturity(5000, 0, 30);

        $this->assertSame(180000000, $r['total_contributed_paise']); // 5000 * 12 * 30 = ₹1,80,00,000
        $this->assertSame(0, $r['interest_paise']);
    }

    public function test_nps_rejects_invalid_input(): void
    {
        foreach ([
            [0, 10, 30],           // zero contribution
            [-5000, 10, 30],       // negative contribution
            [5000, -1, 30],        // negative rate
            [5000, 10, 0],         // zero tenure
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::npsMaturity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'npsMaturity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_gratuity_eligible(): void
    {
        // ₹50,000 salary, 7 years service -> eligible
        $r = FinancialCalculator::gratuity(50000, 7);

        $this->assertTrue($r['eligible']);
        // (50000 × 15 × 7) / 26 = 201,923.08 -> ₹2,01,923.08
        $this->assertSame(20192308, $r['gratuity_paise']);
    }

    public function test_gratuity_not_eligible(): void
    {
        // ₹50,000 salary, 4 years service -> not eligible
        $r = FinancialCalculator::gratuity(50000, 4);

        $this->assertFalse($r['eligible']);
        $this->assertSame(0, $r['gratuity_paise']);
    }

    public function test_gratuity_rejects_invalid_input(): void
    {
        foreach ([
            [0, 7],                // zero salary
            [-50000, 7],           // negative salary
            [50000, -1],           // negative years
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::gratuity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'gratuity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_retirement_corpus_known_values(): void
    {
        // ₹50,000/month expense, 6% inflation, 7% post-return, 20 years to retire, 20 post-retirement years
        $r = FinancialCalculator::retirementCorpus(50000, 6, 7, 20, 20);

        $this->assertGreaterThan(0, $r['corpus_needed_paise']);
        $this->assertGreaterThan(5000000, $r['future_monthly_expense_inr']); // inflated expense
    }

    public function test_retirement_zero_inflation(): void
    {
        $r = FinancialCalculator::retirementCorpus(50000, 0, 7, 20, 20);

        $this->assertSame('₹50,000.00', $r['future_monthly_expense_inr']); // no inflation
    }

    public function test_retirement_rejects_invalid_input(): void
    {
        foreach ([
            [0, 6, 7, 20, 20],           // zero expense
            [-50000, 6, 7, 20, 20],      // negative expense
            [50000, -1, 7, 20, 20],      // negative inflation
            [50000, 6, -1, 20, 20],      // negative post-return
            [50000, 6, 7, -1, 20],       // negative years to retirement
            [50000, 6, 7, 20, 0],        // zero post-retirement years
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::retirementCorpus(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'retirementCorpus(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_lumpsum_known_values(): void
    {
        // ₹1,00,000 at 10% for 5 years -> 100000 × 1.1^5 ≈ 161,051
        $r = FinancialCalculator::lumpsumMaturity(100000, 10, 5);

        $this->assertGreaterThan(15000000, $r['maturity_paise']);   // > ₹15,00,000
        $this->assertLessThan(17000000, $r['maturity_paise']);      // < ₹17,00,000
        $this->assertSame($r['principal_paise'] + $r['interest_paise'], $r['maturity_paise']);
    }

    public function test_lumpsum_zero_rate(): void
    {
        $r = FinancialCalculator::lumpsumMaturity(100000, 0, 5);

        $this->assertSame(10000000, $r['maturity_paise']);   // ₹10,00,000
        $this->assertSame(0, $r['interest_paise']);
    }

    public function test_lumpsum_rejects_invalid_input(): void
    {
        foreach ([
            [0, 10, 5],            // zero principal
            [-100000, 10, 5],      // negative principal
            [100000, -1, 5],       // negative rate
            [100000, 10, -1],      // negative years
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::lumpsumMaturity(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'lumpsumMaturity(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_cagr_known_values(): void
    {
        // ₹1,00,000 to ₹2,00,000 in 5 years -> CAGR = (2)^(1/5) - 1 ≈ 14.87%
        $r = FinancialCalculator::cagr(100000, 200000, 5);

        $this->assertGreaterThan(14, $r['cagr_percent']);
        $this->assertLessThan(16, $r['cagr_percent']);
    }

    public function test_cagr_rejects_invalid_input(): void
    {
        foreach ([
            [0, 200000, 5],        // zero beginning
            [100000, 0, 5],        // zero ending
            [100000, 200000, 0],   // zero years
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::cagr(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'cagr(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_xirr_known_values(): void
    {
        // Invest ₹1,00,000 on 2024-01-01, receive ₹50,000 on 2025-01-01 and ₹70,000 on 2026-01-01
        $r = FinancialCalculator::xirr([
            ['date' => '2024-01-01', 'amount' => -100000],
            ['date' => '2025-01-01', 'amount' => 50000],
            ['date' => '2026-01-01', 'amount' => 70000],
        ]);

        $this->assertNotNull($r['xirr_percent']);
        $this->assertGreaterThan(0, $r['xirr_percent']);
    }

    public function test_xirr_rejects_insufficient_flows(): void
    {
        $threw = false;
        try {
            FinancialCalculator::xirr([['date' => '2024-01-01', 'amount' => -100000]]);
        } catch (InvalidArgumentException) {
            $threw = true;
        }
        $this->assertTrue($threw);
    }

    public function test_credit_card_repayment_known_values(): void
    {
        // ₹50,000 at 36% with ₹2,000/month
        $r = FinancialCalculator::creditCardRepayment(50000, 36, 2000);

        $this->assertGreaterThan(0, $r['months_to_pay_off']);
        $this->assertGreaterThan(0, $r['total_interest_paise']);
        $this->assertSame($r['total_paid_paise'], 5000000 + $r['total_interest_paise']);
    }

    public function test_credit_card_repayment_rejects_invalid_input(): void
    {
        foreach ([
            [0, 36, 2000],         // zero outstanding
            [-50000, 36, 2000],    // negative outstanding
            [50000, -1, 2000],     // negative rate
            [50000, 36, 0],        // zero payment
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::creditCardRepayment(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'creditCardRepayment(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_loan_prepayment_known_values(): void
    {
        // ₹10,00,000 at 8.5% for 120 months, prepay ₹2,00,000
        $r = FinancialCalculator::loanPrepayment(1000000, 8.5, 120, 200000);

        $this->assertGreaterThan(0, $r['original_emi_paise']);
        $this->assertLessThan($r['original_total_interest_paise'], $r['new_total_interest_paise'] + 1); // savings >= 0
        $this->assertTrue($r['new_tenure_months'] < 120); // tenure reduced
        $this->assertGreaterThanOrEqual(0, $r['interest_savings_paise']);
    }

    public function test_loan_prepayment_full_payoff(): void
    {
        // Prepay entire principal -> tenure 0
        $r = FinancialCalculator::loanPrepayment(1000000, 8.5, 120, 1000000);

        $this->assertSame(0, $r['new_tenure_months']);
        $this->assertSame(0, $r['new_total_interest_paise']);
        $this->assertSame($r['original_total_interest_paise'], $r['interest_savings_paise']);
    }

    public function test_loan_prepayment_rejects_invalid_input(): void
    {
        foreach ([
            [0, 8.5, 120, 100000],     // zero principal
            [-1000000, 8.5, 120, 100000], // negative principal
            [1000000, -1, 120, 100000], // negative rate
            [1000000, 8.5, 0, 100000],  // zero tenure
            [1000000, 8.5, 120, -100000], // negative prepayment
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::loanPrepayment(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'loanPrepayment(' . implode(', ', $args) . ') should throw');
        }
    }

    public function test_take_home_salary_known_values(): void
    {
        // ₹10,00,000 CTC, 50% basic
        $r = FinancialCalculator::takeHomeSalary(1000000, 50);

        $this->assertGreaterThan(0, $r['take_home_paise']);
        $this->assertTrue($r['take_home_paise'] < $r['ctc_paise']); // take home < CTC
        $this->assertGreaterThan(0, $r['epf_employee_paise']);
        $this->assertGreaterThan(0, $r['income_tax_paise']);
    }

    public function test_take_home_salary_rejects_invalid_input(): void
    {
        foreach ([
            [0, 50],                 // zero CTC
            [-1000000, 50],          // negative CTC
            [1000000, 0],            // zero basic%
            [1000000, 101],          // basic% > 100
        ] as $args) {
            $threw = false;
            try {
                FinancialCalculator::takeHomeSalary(...$args);
            } catch (InvalidArgumentException) {
                $threw = true;
            }
            $this->assertTrue($threw, 'takeHomeSalary(' . implode(', ', $args) . ') should throw');
        }
    }
}
