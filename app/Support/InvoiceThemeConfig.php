<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Per-tenant configurable invoice theme labels.
 *
 * Each theme exposes a fixed dictionary of label keys. Tenants may override any
 * label by storing `invoice_theme_config[theme][key]` on their tenant record.
 * Overrides are merged over the built-in defaults so a missing key always falls
 * back to the design default.
 */
final class InvoiceThemeConfig
{
    /** All label keys that tenants are allowed to override per theme. */
    public const COMPOSITION_KEYS = [
        'document_type',
        'gstin_label',
        'composition_banner',
        'business_subtitle',
        'bill_no_label',
        'date_label',
        'phone_label',
        'billed_to',
        'training_details',
        'place_of_supply_label',
        'vehicle_number_label',
        'joining_date_label',
        'column_number',
        'column_description',
        'column_sac',
        'column_qty',
        'column_unit',
        'column_mrp',
        'column_rate',
        'column_net_amount',
        'column_unit_price',
        'column_amount',
        'total_value_label',
        'amount_in_words_label',
        'payment_mode_label',
        'payment_mode_value',
        'total_amount_label',
        'received_label',
        'balance_due_label',
        'terms_title',
        'terms_body',
        'bank_details_label',
        'bank_details',
        'signatory_prefix',
        'signatory_label',
        'signatory_name',
        'currency_symbol',
        'amount_in_words',
        'hide_footer_branding',
    ];

    /** Composition theme label defaults (design tokens). */
    public const COMPOSITION_DEFAULTS = [
        'document_type' => 'Tax Invoice',
        'gstin_label' => 'GSTIN:',
        'composition_banner' => '',
        'business_subtitle' => '',
        'bill_no_label' => 'Bill No.:',
        'date_label' => 'Date:',
        'phone_label' => 'Phone:',
        'billed_to' => 'Billed To',
        'training_details' => 'Training Details',
        'place_of_supply_label' => 'Place of Supply',
        'vehicle_number_label' => 'Vehicle Number',
        'joining_date_label' => 'Joining Date',
        'column_number' => '#',
        'column_description' => 'Description of Service',
        'column_sac' => 'SAC',
        'column_qty' => 'Qty',
        'column_unit' => 'Unit',
        'column_mrp' => 'MRP',
        'column_rate' => 'Rate',
        'column_net_amount' => 'Net Amount',
        'column_unit_price' => 'Unit Price',
        'column_amount' => 'Amount',
        'total_value_label' => 'Total Value',
        'amount_in_words_label' => 'Amount in Words',
        'payment_mode_label' => 'Payment Mode:',
        'payment_mode_value' => 'Cash Payment',
        'total_amount_label' => 'Total Amount',
        'received_label' => 'Received',
        'balance_due_label' => 'Balance Due',
        'terms_title' => 'Terms & Conditions',
        'terms_body' => '1. Fees are non-refundable and non-adjustable. 2. Course must be completed within 45 days from the date of admission. 3. A minimum of 75% of the total fee must be paid on the date of admission. 4. Please carry original documents for both the Learner&#39;s and Permanent Licence tests. 5. Candidates must arrive at least 10 minutes before their scheduled session. 6. If a candidate is late, the missed training session will continue on the next scheduled day. 7. Permanent licences are delivered by post to your registered address within 60 to 65 days.',
        'bank_details_label' => 'Bank Details',
        'bank_details' => '',
        'signatory_prefix' => 'For',
        'signatory_label' => 'Authorised Signatory',
        'signatory_name' => '',
        'currency_symbol' => '₹',
        'amount_in_words' => '',
        'hide_footer_branding' => 'false',
    ];

    /** Driving-school theme label defaults. */
    public const DRIVING_SCHOOL_DEFAULTS = [
        'document_type' => 'Tax Invoice',
        'gstin_label' => 'GSTIN:',
        'composition_banner' => '',
        'business_subtitle' => 'Motor Driving Training & Licensing Assistance',
        'bill_no_label' => 'Bill No.:',
        'date_label' => 'Date:',
        'phone_label' => 'Phone:',
        'billed_to' => 'Billed To',
        'training_details' => 'Training Details',
        'place_of_supply_label' => 'Place of Supply',
        'vehicle_number_label' => 'Vehicle Number',
        'joining_date_label' => 'Joining Date',
        'column_number' => '#',
        'column_description' => 'Description of Service',
        'column_sac' => 'SAC',
        'column_qty' => 'Qty',
        'column_unit' => 'Unit',
        'column_mrp' => 'MRP',
        'column_rate' => 'Rate',
        'column_net_amount' => 'Net Amount',
        'column_unit_price' => 'Unit Price',
        'column_amount' => 'Amount',
        'total_value_label' => 'Total Value',
        'amount_in_words_label' => 'Amount in Words',
        'payment_mode_label' => 'Payment Mode:',
        'payment_mode_value' => 'Cash Payment',
        'total_amount_label' => 'Total Amount',
        'received_label' => 'Received',
        'balance_due_label' => 'Balance Due',
        'terms_title' => 'Terms & Conditions',
        'terms_body' => '1. Fees are non-refundable and non-adjustable. 2. Course must be completed within 45 days from the date of admission. 3. A minimum of 75% of the total fee must be paid on the date of admission. 4. Please carry original documents for both the Learner&#39;s and Permanent Licence tests. 5. Candidates must arrive at least 10 minutes before their scheduled session. 6. If a candidate is late, the missed training session will continue on the next scheduled day. 7. Permanent licences are delivered by post to your registered address within 60 to 65 days.',
        'bank_details_label' => 'Bank Details',
        'bank_details' => '',
        'signatory_prefix' => 'For',
        'signatory_label' => 'Authorised Signatory',
        'signatory_name' => '',
        'currency_symbol' => '₹',
        'amount_in_words' => '',
        'hide_footer_branding' => 'false',
    ];

    /** Theme => allowed override keys. */
    private const THEME_KEYS = [
        'composition' => self::COMPOSITION_KEYS,
        'driving-school' => self::COMPOSITION_KEYS,
    ];

    /** Theme => defaults. */
    private const THEME_DEFAULTS = [
        'composition' => self::COMPOSITION_DEFAULTS,
        'driving-school' => self::DRIVING_SCHOOL_DEFAULTS,
    ];

    /** Return the allowed override keys for a theme. */
    public static function keys(string $theme): array
    {
        return self::THEME_KEYS[$theme] ?? [];
    }

    /** Return every default label for a theme. */
    public static function defaults(string $theme): array
    {
        return self::THEME_DEFAULTS[$theme] ?? [];
    }

    /**
     * Resolve a single label for a tenant/theme/key. Tenant override wins,
     * otherwise the built-in default. Returns null when the key is unknown.
     */
    public static function get(?Tenant $tenant, string $theme, string $key): ?string
    {
        $defaults = self::defaults($theme);
        if (! array_key_exists($key, $defaults)) {
            return null;
        }

        $config = $tenant?->invoice_theme_config ?? null;
        $override = is_array($config)
            && isset($config[$theme])
            && is_array($config[$theme])
            && array_key_exists($key, $config[$theme])
            ? $config[$theme][$key]
            : null;

        if ($override === null || $override === '') {
            return $defaults[$key];
        }

        return (string) $override;
    }

    /**
     * Resolve every label for a tenant/theme, defaults merged with tenant overrides.
     */
    public static function all(?Tenant $tenant, string $theme): array
    {
        $defaults = self::defaults($theme);
        $config = $tenant?->invoice_theme_config ?? null;
        $overrides = is_array($config) && isset($config[$theme]) && is_array($config[$theme])
            ? $config[$theme]
            : [];

        return array_merge($defaults, array_filter($overrides, fn ($k) => array_key_exists($k, $defaults), ARRAY_FILTER_USE_KEY));
    }
}
