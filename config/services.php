<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'assistant' => [
        'base_url' => env('ASSISTANT_BASE_URL', 'https://api.groq.com/openai/v1'),
        'api_key' => env('ASSISTANT_API_KEY'),
        'model' => env('ASSISTANT_MODEL', 'openai/gpt-oss-20b'),
        'timeout' => env('ASSISTANT_TIMEOUT', 45),
    ],

    'paymob' => [
        'intention_base_url' => env('PAYMOB_INTENTION_BASE_URL', 'https://accept.paymob.com'),
        'checkout_base_url' => env('PAYMOB_CHECKOUT_BASE_URL', 'https://accept.paymob.com'),
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com/api'),
        'secret_key' => env('PAYMOB_SECRET_KEY', env('PAYMOB_API_KEY')),
        'api_key' => env('PAYMOB_API_KEY'),
        'public_key' => env('PAYMOB_PUBLIC_KEY'),
        'integration_id' => env('PAYMOB_INTEGRATION_ID'),
        'iframe_id' => env('PAYMOB_IFRAME_ID'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        'currency' => env('PAYMOB_CURRENCY', 'EGP'),
        'notification_url' => env('PAYMOB_NOTIFICATION_URL'),
        'redirection_url' => env('PAYMOB_REDIRECTION_URL'),
        'timeout' => (int) env('PAYMOB_TIMEOUT', 30),
        'integrations' => [
            'card' => env('PAYMOB_CARD_INTEGRATION_ID', env('PAYMOB_INTEGRATION_ID')),
            'wallet' => env('PAYMOB_WALLET_INTEGRATION_ID'),
            'kiosk' => env('PAYMOB_KIOSK_INTEGRATION_ID'),
        ],
    ],

];
