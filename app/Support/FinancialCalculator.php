<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Pure financial maths in integer paise. Never floats for money.
 *
 * EMI uses reducing-balance formula:
 *   EMI = P * r * (1+r)^n / ((1+r)^n - 1)
 *   r = annual_rate / (12 * 100),  n = tenure in months
 * Total interest = EMI * n - P.
 *
 * Rounding: intermediate powers use float, final outputs are rounded to
 * integer paise. The last EMI may differ by a few paise due to rounding
 * (standard industry practice).
 */
final class FinancialCalculator
{
    /**
     * Reducing-balance EMI calculation.
     *
     * @return array{emi_paise:int, total_interest_paise:int, total_amount_paise:int, monthly_rate_percent:string}
     */
    public static function emi(float|int|string $principal, float|int|string $annualRatePercent, int $tenureMonths): array
    {
        $principalPaise = Money::toPaise($principal);
        $rate = (float) $annualRatePercent;
        $months = (int) $tenureMonths;

        if ($principalPaise <= 0) {
            throw new InvalidArgumentException('Principal must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Annual rate cannot be negative.');
        }
        if ($months <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero months.');
        }

        if ($rate === 0.0) {
            $emiPaise = intdiv($principalPaise, $months);
            return [
                'emi_paise' => $emiPaise,
                'total_interest_paise' => 0,
                'total_amount_paise' => $principalPaise,
                'monthly_rate_percent' => '0.00',
            ];
        }

        $monthlyRate = $rate / (12 * 100);
        $pow = pow(1 + $monthlyRate, $months);
        $emi = $principalPaise * $monthlyRate * $pow / ($pow - 1);
        $emiPaise = (int) round($emi);

        $totalAmount = (int) round($emiPaise * $months);
        $totalInterest = $totalAmount - $principalPaise;

        return [
            'emi_paise' => $emiPaise,
            'total_interest_paise' => $totalInterest,
            'total_amount_paise' => $totalAmount,
            'monthly_rate_percent' => number_format($monthlyRate * 100, 2, '.', ''),
        ];
    }

    /**
     * Simple interest: SI = P * R * T / 100.
     *
     * @return array{interest_paise:int, total_amount_paise:int}
     */
    public static function simpleInterest(float|int|string $principal, float|int|string $annualRatePercent, float|int|string $years): array
    {
        $principalPaise = Money::toPaise($principal);
        $rate = (float) $annualRatePercent;
        $time = (float) $years;

        if ($principalPaise <= 0) {
            throw new InvalidArgumentException('Principal must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($time < 0) {
            throw new InvalidArgumentException('Time cannot be negative.');
        }

        $interestPaise = (int) round($principalPaise * $rate * $time / 100);
        $totalAmount = $principalPaise + $interestPaise;

        return [
            'interest_paise' => $interestPaise,
            'total_amount_paise' => $totalAmount,
        ];
    }

    /**
     * Compound interest: A = P * (1 + R/100)^T, compounded annually.
     *
     * @return array{interest_paise:int, total_amount_paise:int}
     */
    public static function compoundInterest(float|int|string $principal, float|int|string $annualRatePercent, float|int|string $years): array
    {
        $principalPaise = Money::toPaise($principal);
        $rate = (float) $annualRatePercent;
        $time = (float) $years;

        if ($principalPaise <= 0) {
            throw new InvalidArgumentException('Principal must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($time < 0) {
            throw new InvalidArgumentException('Time cannot be negative.');
        }

        if ($rate === 0.0 || $time === 0.0) {
            return [
                'interest_paise' => 0,
                'total_amount_paise' => $principalPaise,
            ];
        }

        $amount = $principalPaise * pow(1 + $rate / 100, $time);
        $totalAmount = (int) round($amount);
        $interest = $totalAmount - $principalPaise;

        return [
            'interest_paise' => $interest,
            'total_amount_paise' => $totalAmount,
        ];
    }

    /**
     * Fixed Deposit maturity (compound interest, annual compounding).
     * Alias for compoundInterest for semantic clarity.
     *
     * @return array{maturity_paise:int, interest_paise:int}
     */
    public static function fdMaturity(float|int|string $principal, float|int|string $annualRatePercent, float|int|string $years): array
    {
        $result = self::compoundInterest($principal, $annualRatePercent, $years);

        return [
            'maturity_paise' => $result['total_amount_paise'],
            'interest_paise' => $result['interest_paise'],
        ];
    }

    /**
     * Recurring Deposit maturity. Monthly deposit D for n months at annual rate R,
     * compounded quarterly (standard Indian RD formula).
     *
     * Each monthly deposit earns quarterly-compound interest for the months remaining.
     * Monthly equivalent rate m = (1 + R/400)^(1/3) - 1.
     * Maturity = D * ((1 + m)^n - 1) / m.
     *
     * @return array{maturity_paise:int, total_deposit_paise:int, interest_paise:int}
     */
    public static function rdMaturity(float|int|string $monthlyDeposit, float|int|string $annualRatePercent, int $tenureMonths): array
    {
        $depositPaise = Money::toPaise($monthlyDeposit);
        $rate = (float) $annualRatePercent;
        $months = (int) $tenureMonths;

        if ($depositPaise <= 0) {
            throw new InvalidArgumentException('Monthly deposit must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($months <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero months.');
        }

        $totalDeposit = $depositPaise * $months;

        if ($rate === 0.0) {
            return [
                'maturity_paise' => $totalDeposit,
                'total_deposit_paise' => $totalDeposit,
                'interest_paise' => 0,
            ];
        }

        $quarterlyRate = $rate / 400;
        $monthlyRate = pow(1 + $quarterlyRate, 1.0 / 3.0) - 1.0;

        $maturity = $depositPaise * (pow(1 + $monthlyRate, $months) - 1) / $monthlyRate;
        $maturityPaise = (int) round($maturity);
        $interest = $maturityPaise - $totalDeposit;

        return [
            'maturity_paise' => $maturityPaise,
            'total_deposit_paise' => $totalDeposit,
            'interest_paise' => $interest,
        ];
    }

    /**
     * GST calculation using InvoiceCalculator (integer paise, slab-restricted).
     *
     * @param  array<int, array{description:mixed, qty:mixed, rate:mixed, gst_rate:mixed, hsn_sac_code?:mixed}>  $lines
     * @return array{subtotal_paise:int, cgst_paise:int, sgst_paise:int, igst_paise:int, tax_paise:int, total_paise:int}
     */
    public static function gst(array $lines, bool $taxInclusive = false, string $supplyType = 'intra_state'): array
    {
        if ($lines === []) {
            throw new InvalidArgumentException('At least one line is required.');
        }

        return InvoiceCalculator::calculate($lines, $taxInclusive, $supplyType);
    }

    /**
     * SIP maturity. Monthly investment D for n years at annual rate R,
     * compounded monthly. Formula: FV = D * [((1 + r)^n - 1) / r] * (1 + r),
     * where r = R / (12 * 100), n = years * 12.
     *
     * @return array{maturity_paise:int, total_invested_paise:int, interest_paise:int}
     */
    public static function sipMaturity(float|int|string $monthlyInvestment, float|int|string $annualRatePercent, int $tenureYears): array
    {
        $depositPaise = Money::toPaise($monthlyInvestment);
        $rate = (float) $annualRatePercent;
        $years = (int) $tenureYears;

        if ($depositPaise <= 0) {
            throw new InvalidArgumentException('Monthly investment must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($years <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero years.');
        }

        $months = $years * 12;
        $totalInvested = $depositPaise * $months;

        if ($rate === 0.0) {
            return [
                'maturity_paise' => $totalInvested,
                'total_invested_paise' => $totalInvested,
                'interest_paise' => 0,
            ];
        }

        $monthlyRate = $rate / (12 * 100);
        $maturity = $depositPaise * (pow(1 + $monthlyRate, $months) - 1) / $monthlyRate * (1 + $monthlyRate);
        $maturityPaise = (int) round($maturity);
        $interest = $maturityPaise - $totalInvested;

        return [
            'maturity_paise' => $maturityPaise,
            'total_invested_paise' => $totalInvested,
            'interest_paise' => $interest,
        ];
    }

    /**
     * PPF maturity. Annual contribution C for n years at annual rate R,
     * compounded annually (contribution at end of each year).
     * Formula: FV = C * [((1 + R)^n - 1) / R].
     *
     * @return array{maturity_paise:int, total_contributed_paise:int, interest_paise:int}
     */
    public static function ppfMaturity(float|int|string $annualContribution, float|int|string $annualRatePercent, int $tenureYears): array
    {
        $contributionPaise = Money::toPaise($annualContribution);
        $rate = (float) $annualRatePercent;
        $years = (int) $tenureYears;

        if ($contributionPaise <= 0) {
            throw new InvalidArgumentException('Annual contribution must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($years <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero years.');
        }

        $totalContributed = $contributionPaise * $years;

        if ($rate === 0.0) {
            return [
                'maturity_paise' => $totalContributed,
                'total_contributed_paise' => $totalContributed,
                'interest_paise' => 0,
            ];
        }

        $annualRate = $rate / 100;
        $maturity = $contributionPaise * (pow(1 + $annualRate, $years) - 1) / $annualRate;
        $maturityPaise = (int) round($maturity);
        $interest = $maturityPaise - $totalContributed;

        return [
            'maturity_paise' => $maturityPaise,
            'total_contributed_paise' => $totalContributed,
            'interest_paise' => $interest,
        ];
    }

    /**
     * Indian income tax (new regime, FY 2026-27 / AY 2027-28).
     * Slabs: 0-3L:0%, 3-6L:5%, 6-9L:10%, 9-12L:15%, 12-15L:20%, >15L:30%.
     * Plus 4% health & education cess on tax.
     *
     * @return array{tax_paise:int, cess_paise:int, total_paise:int, slabs:array}
     */
    public static function incomeTaxNewRegime(float|int|string $annualIncome): array
    {
        $incomePaise = Money::toPaise($annualIncome);

        if ($incomePaise < 0) {
            throw new InvalidArgumentException('Annual income cannot be negative.');
        }

        // Slabs in paise: [upper_bound_paise, rate_percent]
        $slabs = [
            [30000000, 0],     // 0 - 3,00,000
            [60000000, 5],     // 3,00,001 - 6,00,000
            [90000000, 10],    // 6,00,001 - 9,00,000
            [120000000, 15],   // 9,00,001 - 12,00,000
            [150000000, 20],   // 12,00,001 - 15,00,000
            [PHP_INT_MAX, 30], // above 15,00,000
        ];

        $taxPaise = 0;
        $previousBound = 0;
        $slabDetails = [];

        foreach ($slabs as [$bound, $rate]) {
            if ($incomePaise <= $previousBound) {
                break;
            }
            $taxableInSlab = min($incomePaise, $bound) - $previousBound;
            if ($taxableInSlab > 0) {
                $slabTax = (int) round($taxableInSlab * $rate / 100);
                $taxPaise += $slabTax;
                $slabDetails[] = [
                    'from_inr' => Money::inr($previousBound),
                    'to_inr' => $bound === PHP_INT_MAX ? '∞' : Money::inr($bound),
                    'rate' => $rate,
                    'tax_inr' => Money::inr($slabTax),
                ];
            }
            $previousBound = $bound;
        }

        $cessPaise = (int) round($taxPaise * 4 / 100);
        $totalPaise = $taxPaise + $cessPaise;

        return [
            'tax_paise' => $taxPaise,
            'cess_paise' => $cessPaise,
            'total_paise' => $totalPaise,
            'slabs' => $slabDetails,
            'income_inr' => Money::inr($incomePaise),
            'tax_inr' => Money::inr($taxPaise),
            'cess_inr' => Money::inr($cessPaise),
            'total_inr' => Money::inr($totalPaise),
        ];
    }

    /**
     * Step-up SIP maturity. Monthly investment starts at D and increases by
     * stepUpRate percent each year. Compounded monthly.
     *
     * @return array{maturity_paise:int, total_invested_paise:int, interest_paise:int, yearly_breakdown:array}
     */
    public static function stepUpSipMaturity(float|int|string $monthlyInvestment, float|int|string $annualRatePercent, float|int|string $stepUpRatePercent, int $tenureYears): array
    {
        $depositPaise = Money::toPaise($monthlyInvestment);
        $rate = (float) $annualRatePercent;
        $stepUp = (float) $stepUpRatePercent;
        $years = (int) $tenureYears;

        if ($depositPaise <= 0) {
            throw new InvalidArgumentException('Monthly investment must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($stepUp < 0) {
            throw new InvalidArgumentException('Step-up rate cannot be negative.');
        }
        if ($years <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero years.');
        }

        $monthlyRate = $rate / (12 * 100);
        $months = $years * 12;
        $totalInvested = 0;
        $maturity = 0;
        $yearly = [];

        for ($y = 1; $y <= $years; $y++) {
            $yearlyInvestment = (int) round($depositPaise * pow(1 + $stepUp / 100, $y - 1));
            $monthsInYear = min(12, $months - ($y - 1) * 12);
            $monthsRemaining = $months - ($y - 1) * 12;

            // FV of this year's monthly deposits (annuity due), compounded for remaining months after year ends
            $monthsAfterYear = $months - $y * 12;
            $yearFV = 0;
            if ($monthlyRate === 0.0) {
                $yearFV = $yearlyInvestment * $monthsInYear * pow(1, $monthsAfterYear);
            } else {
                // Each monthly deposit in year y compounds for (monthsRemaining - month_index) months
                $annuityFactor = (pow(1 + $monthlyRate, $monthsInYear) - 1) / $monthlyRate * (1 + $monthlyRate);
                $yearFV = $yearlyInvestment * $annuityFactor * pow(1 + $monthlyRate, $monthsAfterYear);
            }

            $totalInvested += $yearlyInvestment * $monthsInYear;
            $maturity += $yearFV;
            $yearly[] = [
                'year' => $y,
                'monthly_investment_inr' => Money::inr((int) round($yearlyInvestment)),
                'invested_inr' => Money::inr((int) round($yearlyInvestment * $monthsInYear)),
            ];
        }

        $maturityPaise = (int) round($maturity);
        $interest = $maturityPaise - $totalInvested;

        return [
            'maturity_paise' => $maturityPaise,
            'total_invested_paise' => $totalInvested,
            'interest_paise' => $interest,
            'yearly_breakdown' => $yearly,
            'maturity_inr' => Money::inr($maturityPaise),
            'total_invested_inr' => Money::inr($totalInvested),
            'interest_inr' => Money::inr($interest),
        ];
    }

    /**
     * EPF maturity. Employee contributes 12% of basic, employer contributes 12%
     * (3.67% EPF + 8.33% EPS). Interest ~8.25% compounded annually on EPF portion.
     * Simplified: monthly contribution = basic * 24%, annual compounding.
     *
     * @return array{maturity_paise:int, employee_contribution_paise:int, employer_contribution_paise:int, interest_paise:int}
     */
    public static function epfMaturity(float|int|string $monthlyBasic, float|int|string $annualRatePercent, int $tenureYears): array
    {
        $basicPaise = Money::toPaise($monthlyBasic);
        $rate = (float) $annualRatePercent;
        $years = (int) $tenureYears;

        if ($basicPaise <= 0) {
            throw new InvalidArgumentException('Monthly basic must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($years <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero years.');
        }

        $employeeMonthly = (int) round($basicPaise * 12 / 100);
        $employerMonthly = (int) round($basicPaise * 12 / 100);
        $totalMonthly = $employeeMonthly + $employerMonthly;
        $months = $years * 12;
        $totalContributed = $totalMonthly * $months;

        if ($rate === 0.0) {
            return [
                'maturity_paise' => $totalContributed,
                'employee_contribution_paise' => $employeeMonthly * $months,
                'employer_contribution_paise' => $employerMonthly * $months,
                'interest_paise' => 0,
            ];
        }

        $monthlyRate = $rate / (12 * 100);
        $maturity = $totalMonthly * (pow(1 + $monthlyRate, $months) - 1) / $monthlyRate * (1 + $monthlyRate);
        $maturityPaise = (int) round($maturity);
        $interest = $maturityPaise - $totalContributed;

        return [
            'maturity_paise' => $maturityPaise,
            'employee_contribution_paise' => $employeeMonthly * $months,
            'employer_contribution_paise' => $employerMonthly * $months,
            'interest_paise' => $interest,
            'maturity_inr' => Money::inr($maturityPaise),
            'total_contributed_inr' => Money::inr($totalContributed),
            'interest_inr' => Money::inr($interest),
        ];
    }

    /**
     * NPS maturity. Monthly contribution D for n years at annual rate R,
     * compounded monthly. At maturity, 60% lump sum + 40% annuity (simplified).
     *
     * @return array{maturity_paise:int, total_contributed_paise:int, interest_paise:int, lump_sum_paise:int, annuity_paise:int}
     */
    public static function npsMaturity(float|int|string $monthlyContribution, float|int|string $annualRatePercent, int $tenureYears): array
    {
        $depositPaise = Money::toPaise($monthlyContribution);
        $rate = (float) $annualRatePercent;
        $years = (int) $tenureYears;

        if ($depositPaise <= 0) {
            throw new InvalidArgumentException('Monthly contribution must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($years <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero years.');
        }

        $months = $years * 12;
        $totalContributed = $depositPaise * $months;

        if ($rate === 0.0) {
            $maturityPaise = $totalContributed;
        } else {
            $monthlyRate = $rate / (12 * 100);
            $maturity = $depositPaise * (pow(1 + $monthlyRate, $months) - 1) / $monthlyRate * (1 + $monthlyRate);
            $maturityPaise = (int) round($maturity);
        }

        $interest = $maturityPaise - $totalContributed;
        $lumpSum = (int) round($maturityPaise * 60 / 100);
        $annuity = $maturityPaise - $lumpSum;

        return [
            'maturity_paise' => $maturityPaise,
            'total_contributed_paise' => $totalContributed,
            'interest_paise' => $interest,
            'lump_sum_paise' => $lumpSum,
            'annuity_paise' => $annuity,
            'maturity_inr' => Money::inr($maturityPaise),
            'total_contributed_inr' => Money::inr($totalContributed),
            'interest_inr' => Money::inr($interest),
            'lump_sum_inr' => Money::inr($lumpSum),
            'annuity_inr' => Money::inr($annuity),
        ];
    }

    /**
     * Gratuity under Payment of Gratuity Act 1972.
     * Gratuity = (Last drawn salary × 15 × years of service) / 26.
     * Eligible after 5 years of continuous service.
     *
     * @return array{eligible:bool, gratuity_paise:int, years_of_service:int}
     */
    public static function gratuity(float|int|string $lastDrawnSalary, float|int|string $yearsOfService): array
    {
        $salaryPaise = Money::toPaise($lastDrawnSalary);
        $years = (float) $yearsOfService;

        if ($salaryPaise <= 0) {
            throw new InvalidArgumentException('Last drawn salary must be greater than zero.');
        }
        if ($years < 0) {
            throw new InvalidArgumentException('Years of service cannot be negative.');
        }

        $eligible = $years >= 5;
        $gratuityPaise = 0;

        if ($eligible) {
            $gratuityPaise = (int) round($salaryPaise * 15 * $years / 26);
        }

        return [
            'eligible' => $eligible,
            'gratuity_paise' => $gratuityPaise,
            'years_of_service' => $years,
            'gratuity_inr' => Money::inr($gratuityPaise),
            'salary_inr' => Money::inr($salaryPaise),
        ];
    }

    /**
     * Retirement planning corpus.
     * Corpus needed = monthly expense × 12 × annuity factor for post-retirement years,
     * adjusted for inflation during accumulation.
     *
     * @return array{corpus_needed_paise:int, monthly_expense_paise:int, years_to_retirement:int, post_retirement_years:int, inflation_rate_percent:string}
     */
    public static function retirementCorpus(float|int|string $monthlyExpense, float|int|string $inflationRatePercent, float|int|string $postRetirementReturnPercent, int $yearsToRetirement, int $postRetirementYears): array
    {
        $expensePaise = Money::toPaise($monthlyExpense);
        $inflation = (float) $inflationRatePercent;
        $postReturn = (float) $postRetirementReturnPercent;
        $yToRetire = (int) $yearsToRetirement;
        $yPost = (int) $postRetirementYears;

        if ($expensePaise <= 0) {
            throw new InvalidArgumentException('Monthly expense must be greater than zero.');
        }
        if ($inflation < 0) {
            throw new InvalidArgumentException('Inflation rate cannot be negative.');
        }
        if ($postReturn < 0) {
            throw new InvalidArgumentException('Post-retirement return cannot be negative.');
        }
        if ($yToRetire < 0) {
            throw new InvalidArgumentException('Years to retirement cannot be negative.');
        }
        if ($yPost <= 0) {
            throw new InvalidArgumentException('Post-retirement years must be greater than zero.');
        }

        // Future monthly expense at retirement (inflation adjusted)
        $futureMonthlyExpense = $expensePaise * pow(1 + $inflation / 100, $yToRetire);
        $annualExpenseAtRetirement = $futureMonthlyExpense * 12;

        // Corpus needed = annual expense × annuity factor (present value of annuity due)
        if ($postReturn === 0.0) {
            $corpusPaise = (int) round($annualExpenseAtRetirement * $yPost);
        } else {
            $r = $postReturn / 100;
            $annuityFactor = (1 - pow(1 + $r, -$yPost)) / $r * (1 + $r);
            $corpusPaise = (int) round($annualExpenseAtRetirement * $annuityFactor);
        }

        return [
            'corpus_needed_paise' => $corpusPaise,
            'corpus_needed_inr' => Money::inr($corpusPaise),
            'future_monthly_expense_inr' => Money::inr((int) round($futureMonthlyExpense)),
            'years_to_retirement' => $yToRetire,
            'post_retirement_years' => $yPost,
        ];
    }

    /**
     * Lumpsum investment maturity. P × (1 + R/100)^T, compounded annually.
     *
     * @return array{maturity_paise:int, principal_paise:int, interest_paise:int}
     */
    public static function lumpsumMaturity(float|int|string $principal, float|int|string $annualRatePercent, float|int|string $years): array
    {
        $principalPaise = Money::toPaise($principal);
        $rate = (float) $annualRatePercent;
        $time = (float) $years;

        if ($principalPaise <= 0) {
            throw new InvalidArgumentException('Principal must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($time < 0) {
            throw new InvalidArgumentException('Time cannot be negative.');
        }

        if ($rate === 0.0 || $time === 0.0) {
            return [
                'maturity_paise' => $principalPaise,
                'principal_paise' => $principalPaise,
                'interest_paise' => 0,
            ];
        }

        $amount = $principalPaise * pow(1 + $rate / 100, $time);
        $maturityPaise = (int) round($amount);
        $interest = $maturityPaise - $principalPaise;

        return [
            'maturity_paise' => $maturityPaise,
            'principal_paise' => $principalPaise,
            'interest_paise' => $interest,
            'maturity_inr' => Money::inr($maturityPaise),
            'principal_inr' => Money::inr($principalPaise),
            'interest_inr' => Money::inr($interest),
        ];
    }

    /**
     * CAGR (Compound Annual Growth Rate).
     * CAGR = (Ending Value / Beginning Value)^(1/n) - 1.
     *
     * @return array{cagr_percent:float, beginning_value_paise:int, ending_value_paise:int, years:float}
     */
    public static function cagr(float|int|string $beginningValue, float|int|string $endingValue, float|int|string $years): array
    {
        $beginningPaise = Money::toPaise($beginningValue);
        $endingPaise = Money::toPaise($endingValue);
        $time = (float) $years;

        if ($beginningPaise <= 0) {
            throw new InvalidArgumentException('Beginning value must be greater than zero.');
        }
        if ($endingPaise <= 0) {
            throw new InvalidArgumentException('Ending value must be greater than zero.');
        }
        if ($time <= 0) {
            throw new InvalidArgumentException('Years must be greater than zero.');
        }

        $cagr = (pow($endingPaise / $beginningPaise, 1 / $time) - 1) * 100;

        return [
            'cagr_percent' => round($cagr, 2),
            'beginning_value_paise' => $beginningPaise,
            'ending_value_paise' => $endingPaise,
            'years' => $time,
            'beginning_value_inr' => Money::inr($beginningPaise),
            'ending_value_inr' => Money::inr($endingPaise),
        ];
    }

    /**
     * XIRR approximation using Newton-Raphson for irregular cash flows.
     * Simplified: cash flows array of {date: 'Y-m-d', amount: int paise}.
     * First flow is negative (investment), subsequent can be positive/negative.
     *
     * @param  array<int, array{date:string, amount:int|float|string}>  $cashFlows
     * @return array{xirr_percent:float|null}
     */
    public static function xirr(array $cashFlows): array
    {
        if (count($cashFlows) < 2) {
            throw new InvalidArgumentException('At least two cash flows are required.');
        }

        $baseDate = strtotime($cashFlows[0]['date']);
        $flows = [];
        foreach ($cashFlows as $cf) {
            $days = (strtotime($cf['date']) - $baseDate) / 86400;
            $flows[] = ['days' => $days, 'amount' => Money::toPaise($cf['amount'])];
        }

        // Newton-Raphson
        $guess = 0.1;
        for ($i = 0; $i < 100; $i++) {
            $npv = 0.0;
            $dNpv = 0.0;
            foreach ($flows as $f) {
                $t = $f['days'] / 365.0;
                $factor = pow(1 + $guess, $t);
                $npv += $f['amount'] / $factor;
                $dNpv -= $t * $f['amount'] / ($factor * (1 + $guess));
            }
            if (abs($npv) < 0.01) {
                break;
            }
            $newGuess = $guess - $npv / $dNpv;
            if (abs($newGuess - $guess) < 1e-9) {
                $guess = $newGuess;
                break;
            }
            $guess = $newGuess;
        }

        $xirr = ($guess > -1.0) ? round($guess * 100, 2) : null;

        return [
            'xirr_percent' => $xirr,
        ];
    }

    /**
     * Credit card repayment. Reducing balance with monthly interest.
     * Calculates months to pay off and total interest paid.
     *
     * @return array{months_to_pay_off:int, total_interest_paise:int, total_paid_paise:int}
     */
    public static function creditCardRepayment(float|int|string $outstanding, float|int|string $annualRatePercent, float|int|string $monthlyPayment): array
    {
        $balancePaise = Money::toPaise($outstanding);
        $annualRate = (float) $annualRatePercent;
        $paymentPaise = Money::toPaise($monthlyPayment);

        if ($balancePaise <= 0) {
            throw new InvalidArgumentException('Outstanding balance must be greater than zero.');
        }
        if ($annualRate < 0) {
            throw new InvalidArgumentException('Annual rate cannot be negative.');
        }
        if ($paymentPaise <= 0) {
            throw new InvalidArgumentException('Monthly payment must be greater than zero.');
        }

        $monthlyRate = $annualRate / (12 * 100);
        $months = 0;
        $totalInterest = 0;
        $totalPaid = 0;

        while ($balancePaise > 0 && $months < 1200) { // max 100 years
            $interest = (int) round($balancePaise * $monthlyRate);
            $totalInterest += $interest;
            $balancePaise += $interest;
            $pay = min($paymentPaise, $balancePaise);
            $balancePaise -= $pay;
            $totalPaid += $pay;
            $months++;
        }

        return [
            'months_to_pay_off' => $months,
            'years_to_pay_off' => round($months / 12, 1),
            'total_interest_paise' => $totalInterest,
            'total_paid_paise' => $totalPaid,
            'total_interest_inr' => Money::inr($totalInterest),
            'total_paid_inr' => Money::inr($totalPaid),
        ];
    }

    /**
     * Loan prepayment impact. Calculates new tenure and interest savings
     * after a lump-sum prepayment on a reducing-balance loan.
     *
     * @return array{original_emi_paise:int, original_total_interest_paise:int, new_tenure_months:int, new_total_interest_paise:int, interest_savings_paise:int}
     */
    public static function loanPrepayment(float|int|string $principal, float|int|string $annualRatePercent, int $originalTenureMonths, float|int|string $prepaymentAmount): array
    {
        $principalPaise = Money::toPaise($principal);
        $rate = (float) $annualRatePercent;
        $months = (int) $originalTenureMonths;
        $prepaymentPaise = Money::toPaise($prepaymentAmount);

        if ($principalPaise <= 0) {
            throw new InvalidArgumentException('Principal must be greater than zero.');
        }
        if ($rate < 0) {
            throw new InvalidArgumentException('Rate cannot be negative.');
        }
        if ($months <= 0) {
            throw new InvalidArgumentException('Tenure must be greater than zero months.');
        }
        if ($prepaymentPaise < 0) {
            throw new InvalidArgumentException('Prepayment amount cannot be negative.');
        }

        // Original EMI (pass rupees, not paise, to avoid double conversion)
        $original = self::emi($principal, $rate, $months);
        $originalEmi = $original['emi_paise'];
        $originalTotalInterest = $original['total_interest_paise'];

        // After prepayment: reduce principal, keep same EMI, recalculate tenure
        $newPrincipal = $principalPaise - $prepaymentPaise;
        if ($newPrincipal <= 0) {
            return [
                'original_emi_paise' => $originalEmi,
                'original_total_interest_paise' => $originalTotalInterest,
                'new_tenure_months' => 0,
                'new_total_interest_paise' => 0,
                'interest_savings_paise' => $originalTotalInterest,
            ];
        }

        // Calculate new tenure with same EMI
        $monthlyRate = $rate / (12 * 100);
        if ($monthlyRate === 0.0) {
            $newTenure = (int) ceil($newPrincipal / $originalEmi);
            $newTotalInterest = 0;
        } else {
            // n = -log(1 - P*r/EMI) / log(1+r)
            $ratio = $newPrincipal * $monthlyRate / $originalEmi;
            if ($ratio >= 1.0) {
                // EMI too small to cover interest
                $newTenure = $months;
                $newTotalInterest = $originalTotalInterest;
            } else {
                $newTenure = (int) ceil(-log(1 - $ratio) / log(1 + $monthlyRate));
                $newTotalInterest = (int) round($newTenure * $originalEmi - $newPrincipal);
            }
        }

        $interestSavings = $originalTotalInterest - $newTotalInterest;

        return [
            'original_emi_paise' => $originalEmi,
            'original_total_interest_paise' => $originalTotalInterest,
            'new_tenure_months' => $newTenure,
            'new_total_interest_paise' => $newTotalInterest,
            'interest_savings_paise' => $interestSavings,
            'original_emi_inr' => Money::inr($originalEmi),
            'original_total_interest_inr' => Money::inr($originalTotalInterest),
            'new_total_interest_inr' => Money::inr($newTotalInterest),
            'interest_savings_inr' => Money::inr($interestSavings),
        ];
    }

    /**
     * Take-home salary from CTC (India).
     * Deductions: EPF (12% of basic, capped at ₹15,000 basic), Professional Tax (state-wise, simplified ₹200/month),
     * Income tax (new regime slabs). Simplified model.
     *
     * @return array{ctc_paise:int, basic_paise:int, epf_employee_paise:int, epf_employer_paise:int, professional_tax_paise:int, income_tax_paise:int, take_home_paise:int}
     */
    public static function takeHomeSalary(float|int|string $ctc, float|int|string $basicPercent = 50): array
    {
        $ctcPaise = Money::toPaise($ctc);
        $basicPct = (float) $basicPercent;

        if ($ctcPaise <= 0) {
            throw new InvalidArgumentException('CTC must be greater than zero.');
        }
        if ($basicPct <= 0 || $basicPct > 100) {
            throw new InvalidArgumentException('Basic percent must be between 0 and 100.');
        }

        // Basic = CTC × basic% (annual)
        $basicAnnual = (int) round($ctcPaise * $basicPct / 100);
        $basicMonthly = $basicAnnual / 12;

        // EPF employee = 12% of basic, capped at ₹15,000 basic/month
        $epfCapMonthly = 1500000; // ₹15,00,000 paise = ₹15,000
        $epfBaseMonthly = min($basicMonthly, $epfCapMonthly);
        $epfEmployeeMonthly = (int) round($epfBaseMonthly * 12 / 100);
        $epfEmployerMonthly = (int) round($epfBaseMonthly * 3.67 / 100); // EPF portion of employer

        $epfEmployeeAnnual = $epfEmployeeMonthly * 12;
        $epfEmployerAnnual = $epfEmployerMonthly * 12;

        // Professional tax ₹200/month simplified (annual ₹2,400)
        $professionalTaxAnnual = 240000; // ₹2,400 in paise

        // Taxable income = CTC - EPF employee - Professional tax (convert paise to rupees for incomeTaxNewRegime)
        $taxableIncomeRupees = max(($ctcPaise - $epfEmployeeAnnual - $professionalTaxAnnual) / 100, 0);
        $taxResult = self::incomeTaxNewRegime($taxableIncomeRupees);
        $incomeTaxAnnual = $taxResult['tax_paise'] + $taxResult['cess_paise'];

        $totalDeductions = $epfEmployeeAnnual + $professionalTaxAnnual + $incomeTaxAnnual;
        $takeHomeAnnual = $ctcPaise - $totalDeductions;
        $takeHomeMonthly = (int) round($takeHomeAnnual / 12);

        return [
            'ctc_paise' => $ctcPaise,
            'ctc_inr' => Money::inr($ctcPaise),
            'basic_paise' => $basicAnnual,
            'basic_monthly_inr' => Money::inr((int) round($basicMonthly)),
            'epf_employee_paise' => $epfEmployeeAnnual,
            'epf_employer_paise' => $epfEmployerAnnual,
            'professional_tax_paise' => $professionalTaxAnnual,
            'income_tax_paise' => $incomeTaxAnnual,
            'take_home_paise' => $takeHomeAnnual,
            'take_home_monthly_inr' => Money::inr($takeHomeMonthly),
            'take_home_inr' => Money::inr($takeHomeAnnual),
        ];
    }
}
