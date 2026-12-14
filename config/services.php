<?php

return [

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
  'ndc' => [
    'base_url'    => env('NDC_BASE_URL'),
    'api_key'     => env('NDC_API_KEY'),
    'environment' => env('NDC_ENV', 'sandbox'),   // sandbox | production
    'timeout'     => (int) env('NDC_TIMEOUT', 30),
    // اسم الـ endpoint => المسار بعد الـ base_url. عدّلها لو المزوّد استخدم مسارات مختلفة.
    'paths' => [
        'GetAvailableOffers'       => env('NDC_PATH_OFFERS', 'GetAvailableOffers'),
        'FareConfirmOffer'         => env('NDC_PATH_FARE_CONFIRM', 'FareConfirmOffer'),
        'GetOfferAvailableBundles' => env('NDC_PATH_BUNDLES', 'GetOfferAvailableBundles'),
        'AddPassengersDetails'     => env('NDC_PATH_PASSENGERS', 'AddPassengersDetails'),
        'BookAndPay'               => env('NDC_PATH_BOOK_AND_PAY', 'BookAndPay'),
        'Hold'                     => env('NDC_PATH_HOLD', 'Hold'),
        'Retrieve'                 => env('NDC_PATH_RETRIEVE', 'Retrieve'),
        'Void'                     => env('NDC_PATH_VOID', 'Void'),
        'AgencyBalance'            => env('NDC_PATH_BALANCE', 'AgencyBalance'),
    ],
],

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

];
