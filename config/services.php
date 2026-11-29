<?php

return [
    'otp' => [
        'expose_debug_codes' => env('OTP_EXPOSE_DEBUG_CODES', false),
    ],


    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Provider adapters
    |--------------------------------------------------------------------------
    | The `null` driver is intentional: no payment, flight, eSIM or visa provider
    | contract is connected yet. Adapters must report an honest pending or
    | unavailable state instead of fabricating a provider reference.
    */
    'payments' => [
        'driver' => env('PAYMENT_PROVIDER', 'null'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
        // USD is the only supported currency. The frontend may display another
        // currency locally, but every stored/returned amount is USD cents.
        'currency' => 'USD',
    ],

    'flights' => [
        'driver' => env('FLIGHT_PROVIDER', 'null'),
        'api_key' => env('FLIGHT_API_KEY'),
    ],

    'esim' => [
        'driver' => env('ESIM_PROVIDER', 'null'),
        'api_key' => env('ESIM_API_KEY'),
    ],

    'visa' => [
        'driver' => env('VISA_PROVIDER', 'internal'),
    ],

    'ocr' => [
        'driver' => env('OCR_PROVIDER', 'null'),
        'api_key' => env('OCR_API_KEY'),
    ],

    'messaging' => [
        'driver' => env('MESSAGING_PROVIDER', 'null'),
        'api_key' => env('MESSAGING_API_KEY'),
    ],

    'bank_transfer' => [
        'driver' => env('BANK_TRANSFER_PROVIDER', 'null'),
        'api_key' => env('BANK_TRANSFER_API_KEY'),
    ],

];
