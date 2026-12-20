<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OTP Settings
    |--------------------------------------------------------------------------
    */

    'length' => (int) env('OTP_LENGTH', 6),

    'expires_in_minutes' => (int) env('OTP_EXPIRES_IN_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Rate limiting (requests per hour)
    |--------------------------------------------------------------------------
    */

    'max_requests_per_hour' => (int) env('OTP_MAX_REQUESTS_PER_HOUR', 5),

    /*
    |--------------------------------------------------------------------------
    | SMS provider (HTTP-based, optional)
    |--------------------------------------------------------------------------
    | Set OTP_SMS_ENDPOINT and OTP_SMS_TOKEN in .env to enable real SMS.
    | When not configured, OTP codes are written to the log instead.
    */

    'sms' => [
        'endpoint' => env('OTP_SMS_ENDPOINT'),
        'token' => env('OTP_SMS_TOKEN'),
        'from' => env('OTP_SMS_FROM', 'MAHACORE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp OTP template (Meta Cloud API)
    |--------------------------------------------------------------------------
    | Requires an approved OTP template on the tenant's WhatsApp Business account.
    */

    'whatsapp' => [
        'template' => env('OTP_WHATSAPP_TEMPLATE', 'otp_code'),
        'language' => env('OTP_WHATSAPP_LANGUAGE', 'en'),
    ],

];
