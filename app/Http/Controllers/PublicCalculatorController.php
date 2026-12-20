<?php

namespace App\Http\Controllers;

use App\Support\FinancialCalculator;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use Illuminate\View\View;

/**
 * Public financial calculators (EMI, GST, interest, SIP, PPF, income tax) —
 * SEO landing tools that capture Indian top-of-funnel traffic and funnel
 * visitors into the free trial. No authentication or tenancy required.
 */
class PublicCalculatorController extends Controller
{
    // ---------- EMI ----------

    public function emi(): View
    {
        $principal = request()->query('principal', '500000');
        $rate = request()->query('rate', '8');
        $months = request()->query('months', '12');

        $result = null;
        $error = null;

        if ($principal !== '' && $rate !== '' && $months !== '') {
            try {
                $result = FinancialCalculator::emi((float) $principal, (float) $rate, (int) $months);
                $result['principal_inr'] = Money::inr(Money::toPaise($principal));
                $result['emi_inr'] = Money::inr($result['emi_paise']);
                $result['total_interest_inr'] = Money::inr($result['total_interest_paise']);
                $result['total_amount_inr'] = Money::inr($result['total_amount_paise']);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.emi', [
            'result' => $result,
            'error' => $error,
            'principal' => $principal,
            'rate' => $rate,
            'months' => $months,
        ]);
    }

    // ---------- Loan calculators (EMI-based) ----------

    public function loan(string $type): View
    {
        $principal = request()->query('principal', '500000');
        $rate = request()->query('rate', '8');
        $months = request()->query('months', '12');

        $result = null;
        $error = null;

        if ($principal !== '' && $rate !== '' && $months !== '') {
            try {
                $result = FinancialCalculator::emi((float) $principal, (float) $rate, (int) $months);
                $result['principal_inr'] = Money::inr(Money::toPaise($principal));
                $result['emi_inr'] = Money::inr($result['emi_paise']);
                $result['total_interest_inr'] = Money::inr($result['total_interest_paise']);
                $result['total_amount_inr'] = Money::inr($result['total_amount_paise']);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        $meta = [
            'gold-loan' => [
                'title' => 'gold_loan_title',
                'sub' => 'gold_loan_sub',
                'principal_label' => 'gold_loan_principal',
                'principal_placeholder' => 'gold_loan_principal_placeholder',
                'meta_description' => 'gold_loan_meta_description',
            ],
            'home-loan' => [
                'title' => 'home_loan_title',
                'sub' => 'home_loan_sub',
                'principal_label' => 'home_loan_principal',
                'principal_placeholder' => 'home_loan_principal_placeholder',
                'meta_description' => 'home_loan_meta_description',
            ],
            'car-loan' => [
                'title' => 'car_loan_title',
                'sub' => 'car_loan_sub',
                'principal_label' => 'car_loan_principal',
                'principal_placeholder' => 'car_loan_principal_placeholder',
                'meta_description' => 'car_loan_meta_description',
            ],
            'personal-loan' => [
                'title' => 'personal_loan_title',
                'sub' => 'personal_loan_sub',
                'principal_label' => 'personal_loan_principal',
                'principal_placeholder' => 'personal_loan_principal_placeholder',
                'meta_description' => 'personal_loan_meta_description',
            ],
            'business-loan' => [
                'title' => 'business_loan_title',
                'sub' => 'business_loan_sub',
                'principal_label' => 'business_loan_principal',
                'principal_placeholder' => 'business_loan_principal_placeholder',
                'meta_description' => 'business_loan_meta_description',
            ],
        ];

        $config = $meta[$type] ?? $meta['personal-loan'];

        return view('calculators.loan', [
            'type' => $type,
            'config' => $config,
            'result' => $result,
            'error' => $error,
            'principal' => $principal,
            'rate' => $rate,
            'months' => $months,
        ]);
    }

    // ---------- GST ----------

    public function gst(): View
    {
        $description = request()->query('description', 'Consulting Services');
        $qty = request()->query('qty', '1');
        $rate = request()->query('rate', '10000');
        $gstRate = request()->query('gst_rate', '18');
        $supplyType = request()->query('supply_type', 'intra_state');
        $taxInclusive = filter_var(request()->query('tax_inclusive', '0'), FILTER_VALIDATE_BOOLEAN);

        $result = null;
        $error = null;

        if ($description !== '' && $rate !== '') {
            try {
                $result = FinancialCalculator::gst([
                    [
                        'description' => $description,
                        'qty' => $qty,
                        'rate' => $rate,
                        'gst_rate' => $gstRate,
                    ],
                ], $taxInclusive, $supplyType);

                $result['subtotal_inr'] = Money::inr($result['subtotal_paise']);
                $result['tax_inr'] = Money::inr($result['tax_paise']);
                $result['total_inr'] = Money::inr($result['total_paise']);
                $result['cgst_inr'] = Money::inr($result['cgst_paise']);
                $result['sgst_inr'] = Money::inr($result['sgst_paise']);
                $result['igst_inr'] = Money::inr($result['igst_paise']);
                $result['line_amount_inr'] = Money::inr($result['lines'][0]['amount_paise'] ?? 0);
                $result['line_tax_inr'] = Money::inr($result['lines'][0]['tax_paise'] ?? 0);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.gst', [
            'result' => $result,
            'error' => $error,
            'description' => $description,
            'qty' => $qty,
            'rate' => $rate,
            'gst_rate' => $gstRate,
            'supply_type' => $supplyType,
            'tax_inclusive' => $taxInclusive ? '1' : '0',
        ]);
    }

    // ---------- Interest (simple/compound/FD/RD) ----------

    public function interest(): View
    {
        $principal = request()->query('principal', '100000');
        $rate = request()->query('rate', '7');
        $years = request()->query('years', '5');
        $months = request()->query('months', '');
        $deposit = request()->query('deposit', '');
        $calculator = request()->query('calculator', 'simple');

        $result = null;
        $error = null;

        if ($principal !== '' && $rate !== '' && ($years !== '' || $months !== '')) {
            try {
                $timeYears = $years !== '' ? (float) $years : ((float) $months / 12);

                switch ($calculator) {
                    case 'compound':
                        $result = FinancialCalculator::compoundInterest((float) $principal, (float) $rate, $timeYears);
                        $result['type'] = 'compound';
                        break;
                    case 'fd':
                        $result = FinancialCalculator::fdMaturity((float) $principal, (float) $rate, $timeYears);
                        $result['type'] = 'fd';
                        break;
                    case 'rd':
                        $result = FinancialCalculator::rdMaturity((float) $deposit ?: (float) $principal, (float) $rate, (int) ($months ?: ($years * 12)));
                        $result['type'] = 'rd';
                        break;
                    default:
                        $result = FinancialCalculator::simpleInterest((float) $principal, (float) $rate, $timeYears);
                        $result['type'] = 'simple';
                        $calculator = 'simple';
                        break;
                }

                $result['principal_inr'] = Money::inr(Money::toPaise($principal));
                $result['interest_inr'] = Money::inr($result['interest_paise']);
                $result['total_inr'] = Money::inr($result['total_amount_paise'] ?? $result['maturity_paise']);
                if (isset($result['maturity_paise'])) {
                    $result['maturity_inr'] = Money::inr($result['maturity_paise']);
                }
                if (isset($result['total_deposit_paise'])) {
                    $result['deposit_inr'] = Money::inr($result['total_deposit_paise']);
                }
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.interest', [
            'result' => $result,
            'error' => $error,
            'principal' => $principal,
            'rate' => $rate,
            'years' => $years,
            'months' => $months,
            'deposit' => $deposit,
            'calculator' => $calculator,
        ]);
    }

    // ---------- SIP ----------

    public function sip(): View
    {
        $monthlyInvestment = request()->query('monthly_investment', '5000');
        $rate = request()->query('rate', '12');
        $years = request()->query('years', '10');

        $result = null;
        $error = null;

        if ($monthlyInvestment !== '' && $rate !== '' && $years !== '') {
            try {
                $result = FinancialCalculator::sipMaturity(
                    (float) $monthlyInvestment,
                    (float) $rate,
                    (int) $years
                );
                $result['monthly_investment_inr'] = Money::inr(Money::toPaise($monthlyInvestment));
                $result['total_invested_inr'] = Money::inr($result['total_invested_paise']);
                $result['interest_inr'] = Money::inr($result['interest_paise']);
                $result['maturity_inr'] = Money::inr($result['maturity_paise']);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.sip', [
            'result' => $result,
            'error' => $error,
            'monthly_investment' => $monthlyInvestment,
            'rate' => $rate,
            'years' => $years,
        ]);
    }

    // ---------- PPF ----------

    public function ppf(): View
    {
        $annualContribution = request()->query('annual_contribution', '150000');
        $rate = request()->query('rate', '7.1');
        $years = request()->query('years', '15');

        $result = null;
        $error = null;

        if ($annualContribution !== '' && $rate !== '' && $years !== '') {
            try {
                $result = FinancialCalculator::ppfMaturity(
                    (float) $annualContribution,
                    (float) $rate,
                    (int) $years
                );
                $result['annual_contribution_inr'] = Money::inr(Money::toPaise($annualContribution));
                $result['total_contributed_inr'] = Money::inr($result['total_contributed_paise']);
                $result['interest_inr'] = Money::inr($result['interest_paise']);
                $result['maturity_inr'] = Money::inr($result['maturity_paise']);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.ppf', [
            'result' => $result,
            'error' => $error,
            'annual_contribution' => $annualContribution,
            'rate' => $rate,
            'years' => $years,
        ]);
    }

    // ---------- Income Tax ----------

    public function incomeTax(): View
    {
        $annualIncome = request()->query('annual_income', '1200000');

        $result = null;
        $error = null;

        if ($annualIncome !== '') {
            try {
                $result = FinancialCalculator::incomeTaxNewRegime((float) $annualIncome);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.income-tax', [
            'result' => $result,
            'error' => $error,
            'annual_income' => $annualIncome,
        ]);
    }

    // ---------- Step-up SIP ----------

    public function stepUpSip(): View
    {
        $monthlyInvestment = request()->query('monthly_investment', '5000');
        $rate = request()->query('rate', '12');
        $stepUpRate = request()->query('step_up_rate', '10');
        $years = request()->query('years', '10');

        $result = null;
        $error = null;

        if ($monthlyInvestment !== '' && $rate !== '' && $stepUpRate !== '' && $years !== '') {
            try {
                $result = FinancialCalculator::stepUpSipMaturity(
                    (float) $monthlyInvestment,
                    (float) $rate,
                    (float) $stepUpRate,
                    (int) $years
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.step-up-sip', [
            'result' => $result,
            'error' => $error,
            'monthly_investment' => $monthlyInvestment,
            'rate' => $rate,
            'step_up_rate' => $stepUpRate,
            'years' => $years,
        ]);
    }

    // ---------- EPF ----------

    public function epf(): View
    {
        $monthlyBasic = request()->query('monthly_basic', '50000');
        $rate = request()->query('rate', '8.25');
        $years = request()->query('years', '20');

        $result = null;
        $error = null;

        if ($monthlyBasic !== '' && $rate !== '' && $years !== '') {
            try {
                $result = FinancialCalculator::epfMaturity(
                    (float) $monthlyBasic,
                    (float) $rate,
                    (int) $years
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.epf', [
            'result' => $result,
            'error' => $error,
            'monthly_basic' => $monthlyBasic,
            'rate' => $rate,
            'years' => $years,
        ]);
    }

    // ---------- NPS ----------

    public function nps(): View
    {
        $monthlyContribution = request()->query('monthly_contribution', '5000');
        $rate = request()->query('rate', '10');
        $years = request()->query('years', '20');

        $result = null;
        $error = null;

        if ($monthlyContribution !== '' && $rate !== '' && $years !== '') {
            try {
                $result = FinancialCalculator::npsMaturity(
                    (float) $monthlyContribution,
                    (float) $rate,
                    (int) $years
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.nps', [
            'result' => $result,
            'error' => $error,
            'monthly_contribution' => $monthlyContribution,
            'rate' => $rate,
            'years' => $years,
        ]);
    }

    // ---------- Gratuity ----------

    public function gratuity(): View
    {
        $lastDrawnSalary = request()->query('last_drawn_salary', '50000');
        $yearsOfService = request()->query('years_of_service', '6');

        $result = null;
        $error = null;

        if ($lastDrawnSalary !== '' && $yearsOfService !== '') {
            try {
                $result = FinancialCalculator::gratuity(
                    (float) $lastDrawnSalary,
                    (float) $yearsOfService
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.gratuity', [
            'result' => $result,
            'error' => $error,
            'last_drawn_salary' => $lastDrawnSalary,
            'years_of_service' => $yearsOfService,
        ]);
    }

    // ---------- Retirement ----------

    public function retirement(): View
    {
        $monthlyExpense = request()->query('monthly_expense', '30000');
        $inflationRate = request()->query('inflation_rate', '6');
        $postRetirementReturn = request()->query('post_retirement_return', '8');
        $yearsToRetirement = request()->query('years_to_retirement', '25');
        $postRetirementYears = request()->query('post_retirement_years', '20');

        $result = null;
        $error = null;

        if ($monthlyExpense !== '' && $inflationRate !== '' && $postRetirementReturn !== '' && $yearsToRetirement !== '' && $postRetirementYears !== '') {
            try {
                $result = FinancialCalculator::retirementCorpus(
                    (float) $monthlyExpense,
                    (float) $inflationRate,
                    (float) $postRetirementReturn,
                    (int) $yearsToRetirement,
                    (int) $postRetirementYears
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.retirement', [
            'result' => $result,
            'error' => $error,
            'monthly_expense' => $monthlyExpense,
            'inflation_rate' => $inflationRate,
            'post_retirement_return' => $postRetirementReturn,
            'years_to_retirement' => $yearsToRetirement,
            'post_retirement_years' => $postRetirementYears,
        ]);
    }

    // ---------- Lumpsum ----------

    public function lumpsum(): View
    {
        $principal = request()->query('principal', '100000');
        $rate = request()->query('rate', '10');
        $years = request()->query('years', '10');

        $result = null;
        $error = null;

        if ($principal !== '' && $rate !== '' && $years !== '') {
            try {
                $result = FinancialCalculator::lumpsumMaturity(
                    (float) $principal,
                    (float) $rate,
                    (float) $years
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.lumpsum', [
            'result' => $result,
            'error' => $error,
            'principal' => $principal,
            'rate' => $rate,
            'years' => $years,
        ]);
    }

    // ---------- CAGR ----------

    public function cagr(): View
    {
        $beginningValue = request()->query('beginning_value', '100000');
        $endingValue = request()->query('ending_value', '200000');
        $years = request()->query('years', '5');

        $result = null;
        $error = null;

        if ($beginningValue !== '' && $endingValue !== '' && $years !== '') {
            try {
                $result = FinancialCalculator::cagr(
                    (float) $beginningValue,
                    (float) $endingValue,
                    (float) $years
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.cagr', [
            'result' => $result,
            'error' => $error,
            'beginning_value' => $beginningValue,
            'ending_value' => $endingValue,
            'years' => $years,
        ]);
    }

    // ---------- XIRR ----------

    public function xirr(): View
    {
        // XIRR uses JSON cash flows via query param for simplicity in public URL
        $cashFlowsJson = request()->query('cash_flows', '[{"date":"2025-01-01","amount":-100000},{"date":"2026-01-01","amount":120000}]');
        $result = null;
        $error = null;

        if ($cashFlowsJson !== '') {
            try {
                $cashFlows = json_decode($cashFlowsJson, true);
                if (! is_array($cashFlows) || count($cashFlows) < 2) {
                    throw new \InvalidArgumentException('Provide at least two cash flows as JSON array.');
                }
                $result = FinancialCalculator::xirr($cashFlows);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            } catch (\Exception $e) {
                $error = 'Invalid JSON format.';
            }
        }

        return view('calculators.xirr', [
            'result' => $result,
            'error' => $error,
            'cash_flows' => $cashFlowsJson,
        ]);
    }

    // ---------- Credit Card Repayment ----------

    public function creditCardRepayment(): View
    {
        $outstanding = request()->query('outstanding', '50000');
        $rate = request()->query('rate', '36');
        $monthlyPayment = request()->query('monthly_payment', '2000');

        $result = null;
        $error = null;

        if ($outstanding !== '' && $rate !== '' && $monthlyPayment !== '') {
            try {
                $result = FinancialCalculator::creditCardRepayment(
                    (float) $outstanding,
                    (float) $rate,
                    (float) $monthlyPayment
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.credit-card-repayment', [
            'result' => $result,
            'error' => $error,
            'outstanding' => $outstanding,
            'rate' => $rate,
            'monthly_payment' => $monthlyPayment,
        ]);
    }

    // ---------- Loan Prepayment ----------

    public function loanPrepayment(): View
    {
        $principal = request()->query('principal', '500000');
        $rate = request()->query('rate', '8');
        $months = request()->query('months', '120');
        $prepayment = request()->query('prepayment', '100000');

        $result = null;
        $error = null;

        if ($principal !== '' && $rate !== '' && $months !== '' && $prepayment !== '') {
            try {
                $result = FinancialCalculator::loanPrepayment(
                    (float) $principal,
                    (float) $rate,
                    (int) $months,
                    (float) $prepayment
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.loan-prepayment', [
            'result' => $result,
            'error' => $error,
            'principal' => $principal,
            'rate' => $rate,
            'months' => $months,
            'prepayment' => $prepayment,
        ]);
    }

    // ---------- Take-home Salary ----------

    public function takeHomeSalary(): View
    {
        $ctc = request()->query('ctc', '1200000');
        $basicPercent = request()->query('basic_percent', '50');

        $result = null;
        $error = null;

        if ($ctc !== '') {
            try {
                $result = FinancialCalculator::takeHomeSalary(
                    (float) $ctc,
                    (float) $basicPercent
                );
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return view('calculators.take-home-salary', [
            'result' => $result,
            'error' => $error,
            'ctc' => $ctc,
            'basic_percent' => $basicPercent,
        ]);
    }
}
