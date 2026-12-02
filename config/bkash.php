<?php

return [
    'default' => env('BKASH_ACCOUNT', 'default'),

    'sandbox' => env('BKASH_SANDBOX', true),

    /*
    |--------------------------------------------------------------------------
    | API Version (flexible)
    |--------------------------------------------------------------------------
    | Supported out of the box: 'v2', 'v1.2.0-beta' (alias 'v1').
    | Per-account override: set 'api_version' inside an account.
    | Custom versions: register a profile class under 'versions'.
    */
    'api_version' => env('BKASH_API_VERSION', 'v2'),

    /*
    |--------------------------------------------------------------------------
    | Custom version profiles (extensible)
    |--------------------------------------------------------------------------
    | Map a version name to a class implementing
    | Nafiur\Bkash\Client\VersionProfile (extend AbstractVersionProfile).
    | Future bKash versions can be supported without package changes.
    */
    'versions' => [
        // 'v3' => App\Support\BkashV3Profile::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Endpoint path overrides
    |--------------------------------------------------------------------------
    | Override a single logical endpoint path without a new profile.
    | e.g. ['payment.create' => 'payment/create2']
    */
    'endpoint_overrides' => [],

    'accounts' => [
        'default' => [
            'app_key' => env('BKASH_APP_KEY', ''),
            'app_secret' => env('BKASH_APP_SECRET', ''),
            'username' => env('BKASH_USERNAME', ''),
            'password' => env('BKASH_PASSWORD', ''),
            'callback_url' => env('BKASH_CALLBACK_URL'),
            // Optional per-account overrides:
            // 'api_version' => 'v2',
            // 'endpoint_overrides' => [],
        ],
    ],

    'urls' => [
        'sandbox' => env('BKASH_SANDBOX_URL', 'https://tokenized.sandbox.bka.sh'),
        'production' => env('BKASH_PRODUCTION_URL', 'https://tokenized.pay.bka.sh'),
    ],

    'cache' => [
        'store' => env('BKASH_CACHE_STORE'),
        'prefix' => env('BKASH_CACHE_PREFIX', 'bkash_token_'),
        'ttl_buffer_seconds' => 300, // refresh 5 minutes before expiry
    ],

    'http' => [
        'timeout' => 30,
        'retry' => 2,
        'retry_sleep_ms' => 200,
    ],

    'routes' => [
        'enabled' => env('BKASH_ROUTES_ENABLED', true),
        'prefix' => env('BKASH_ROUTE_PREFIX', 'bkash'),
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhooks / IPN (opt-in)
    |--------------------------------------------------------------------------
    | bKash pushes SNS-formatted transaction notifications to your endpoint.
    | Enable after registering your webhook URL with bKash. The route is
    | registered without the `web` middleware group (no CSRF), but every
    | notification is signature-verified before processing.
    */
    'webhooks' => [
        'enabled' => env('BKASH_WEBHOOKS_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Links (opt-in)
    |--------------------------------------------------------------------------
    | Signed, expiring "invoice links": Bkash::paymentLink()->create([...])
    | returns a URL you can share with a customer; opening it shows a
    | hosted pay page and starts a bKash payment on confirm.
    */
    'payment_links' => [
        'enabled' => env('BKASH_PAYMENT_LINKS_ENABLED', false),
        'expiry_days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel (opt-in)
    |--------------------------------------------------------------------------
    | Minimal publishable dashboard (BKASH_ADMIN_ENABLED). Route access is
    | controlled by the middleware list, so RBAC stays in your app:
    | e.g. ['web', 'auth', 'can:view-bkash-admin'].
    */
    'admin' => [
        'enabled' => env('BKASH_ADMIN_ENABLED', false),
        'middleware' => ['web', 'auth'],
    ],

    'features' => [
        'persist_payments' => env('BKASH_PERSIST_PAYMENTS', false),
        'log_requests' => env('BKASH_LOG_REQUESTS', false),
    ],

    'logging' => [
        'channel' => env('BKASH_LOG_CHANNEL'),
    ],
];
