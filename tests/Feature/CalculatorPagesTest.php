<?php

namespace Tests\Feature;

use Tests\TestCase;

class CalculatorPagesTest extends TestCase
{
    public function test_emi_page_returns_200_for_guest(): void
    {
        $response = $this->get(route('calculators.emi'));

        $response->assertStatus(200);
        $response->assertSee('EMI');
        $response->assertSee('appixen.com');
    }

    public function test_emi_page_shows_result_with_params(): void
    {
        $response = $this->get(route('calculators.emi', [
            'principal' => '120000',
            'rate' => '0',
            'months' => '12',
        ]));

        $response->assertStatus(200);
        $response->assertSee('₹10,000'); // EMI
        $response->assertSee('₹1,20,000'); // Total amount
        $response->assertSee('₹0'); // No interest at 0%
    }

    public function test_gst_page_returns_200_for_guest(): void
    {
        $response = $this->get(route('calculators.gst'));

        $response->assertStatus(200);
        $response->assertSee('GST');
        $response->assertSee('appixen.com');
    }

    public function test_gst_page_shows_result_with_params(): void
    {
        $response = $this->get(route('calculators.gst', [
            'description' => 'Rice',
            'qty' => '2',
            'rate' => '1250.50',
            'gst_rate' => '5',
        ]));

        $response->assertStatus(200);
        $response->assertSee('₹2,501.00'); // subtotal
        $response->assertSee('₹125.05'); // tax at 5%
    }

    public function test_interest_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.interest'));

        $response->assertStatus(200);
        $response->assertSee('Interest');
        $response->assertSee('appixen.com');
    }

    public function test_interest_page_shows_simple_interest_result(): void
    {
        $response = $this->get(route('calculators.interest', [
            'principal' => '50000',
            'rate' => '10',
            'years' => '2',
            'calculator' => 'simple',
        ]));

        $response->assertStatus(200);
        $response->assertSee('₹10,000'); // interest
        $response->assertSee('₹60,000'); // total
    }

    public function test_calculator_pages_require_no_authentication(): void
    {
        foreach ([route('calculators.emi'), route('calculators.gst'), route('calculators.interest')] as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
            $response->assertDontSee('Login');
            $response->assertDontSee('Dashboard');
        }
    }

    public function test_sip_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.sip'));

        $response->assertStatus(200);
        $response->assertSee('SIP');
        $response->assertSee('appixen.com');
    }

    public function test_sip_page_shows_result_with_params(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.sip', [
            'monthly_investment' => '5000',
            'rate' => '12',
            'years' => '10',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Maturity Value');
    }

    public function test_ppf_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.ppf'));

        $response->assertStatus(200);
        $response->assertSee('PPF');
        $response->assertSee('appixen.com');
    }

    public function test_ppf_page_shows_result_with_params(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.ppf', [
            'annual_contribution' => '150000',
            'rate' => '7.1',
            'years' => '15',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Maturity Value');
    }

    public function test_income_tax_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.income-tax'));

        $response->assertStatus(200);
        $response->assertSee('Income Tax');
        $response->assertSee('appixen.com');
    }

    public function test_income_tax_page_shows_result_with_params(): void
    {
        $response = $this->get(route('calculators.income-tax', [
            'annual_income' => '1000000',
        ]));

        $response->assertStatus(200);
        $response->assertSee('₹62,400'); // Total tax
    }

    public function test_gold_loan_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.loan', ['type' => 'gold-loan']));

        $response->assertStatus(200);
        $response->assertSee('Gold Loan');
        $response->assertSee('appixen.com');
    }

    public function test_home_loan_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.loan', ['type' => 'home-loan']));

        $response->assertStatus(200);
        $response->assertSee('Home Loan');
        $response->assertSee('appixen.com');
    }

    public function test_car_loan_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.loan', ['type' => 'car-loan']));

        $response->assertStatus(200);
        $response->assertSee('Car Loan');
        $response->assertSee('appixen.com');
    }

    public function test_personal_loan_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.loan', ['type' => 'personal-loan']));

        $response->assertStatus(200);
        $response->assertSee('Personal Loan');
        $response->assertSee('appixen.com');
    }

    public function test_business_loan_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.loan', ['type' => 'business-loan']));

        $response->assertStatus(200);
        $response->assertSee('Business Loan');
        $response->assertSee('appixen.com');
    }

    public function test_loan_page_shows_emi_result_with_params(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.loan', [
            'type' => 'personal-loan',
            'principal' => '300000',
            'rate' => '12',
            'months' => '24',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Monthly EMI');
    }

    public function test_step_up_sip_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.step-up-sip'));

        $response->assertStatus(200);
        $response->assertSee('Step-up');
        $response->assertSee('appixen.com');
    }

    public function test_step_up_sip_page_shows_result_with_params(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.step-up-sip', [
            'monthly_investment' => '5000',
            'rate' => '12',
            'step_up_rate' => '10',
            'years' => '10',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Maturity Value');
    }

    public function test_epf_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.epf'));

        $response->assertStatus(200);
        $response->assertSee('EPF');
        $response->assertSee('appixen.com');
    }

    public function test_epf_page_shows_result_with_params(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.epf', [
            'monthly_basic' => '50000',
            'rate' => '8.25',
            'years' => '25',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Maturity Value');
    }

    public function test_nps_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.nps'));

        $response->assertStatus(200);
        $response->assertSee('NPS');
        $response->assertSee('appixen.com');
    }

    public function test_gratuity_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.gratuity'));

        $response->assertStatus(200);
        $response->assertSee('Gratuity');
        $response->assertSee('appixen.com');
    }

    public function test_retirement_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.retirement'));

        $response->assertStatus(200);
        $response->assertSee('Retirement');
        $response->assertSee('appixen.com');
    }

    public function test_lumpsum_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.lumpsum'));

        $response->assertStatus(200);
        $response->assertSee('Lumpsum');
        $response->assertSee('appixen.com');
    }

    public function test_cagr_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.cagr'));

        $response->assertStatus(200);
        $response->assertSee('CAGR');
        $response->assertSee('appixen.com');
    }

    public function test_xirr_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.xirr'));

        $response->assertStatus(200);
        $response->assertSee('XIRR');
        $response->assertSee('appixen.com');
    }

    public function test_credit_card_repayment_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.credit-card-repayment'));

        $response->assertStatus(200);
        $response->assertSee('Credit Card');
        $response->assertSee('appixen.com');
    }

    public function test_loan_prepayment_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.loan-prepayment'));

        $response->assertStatus(200);
        $response->assertSee('Loan Prepayment');
        $response->assertSee('appixen.com');
    }

    public function test_take_home_salary_page_returns_200_for_guest(): void
    {
        app()->setLocale('en');
        $response = $this->get(route('calculators.take-home-salary'));

        $response->assertStatus(200);
        $response->assertSee('Take-home');
        $response->assertSee('appixen.com');
    }
}
