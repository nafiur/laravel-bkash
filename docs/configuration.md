---
title: Configuration
weight: 3
---

All settings live in `config/bkash.php` and are environment-driven.

## Credentials

```env
BKASH_ACCOUNT=default
BKASH_SANDBOX=true

BKASH_APP_KEY=
BKASH_APP_SECRET=
BKASH_USERNAME=
BKASH_PASSWORD=
```

Multiple merchant accounts:

```php
'accounts' => [
    'default' => [
        'app_key' => env('BKASH_APP_KEY'),
        'app_secret' => env('BKASH_APP_SECRET'),
        'username' => env('BKASH_USERNAME'),
        'password' => env('BKASH_PASSWORD'),
        'callback_url' => env('BKASH_CALLBACK_URL'),
    ],

    'secondary' => [
        // ...
    ],
],
```

```php
Bkash::account('secondary')->payment()->create([...]);
```

Per-tenant credentials at runtime:

```php
Bkash::withCredentials($tenant->bkashCredentials())->payment()->create([...]);
```

Tokens are cached per account/credential set — tenants never share tokens.

## Environment & API version

```env
BKASH_SANDBOX=true
BKASH_API_VERSION=v2
```

- `BKASH_SANDBOX=true` → `https://tokenized.sandbox.bka.sh`
- `BKASH_SANDBOX=false` → `https://tokenized.pay.bka.sh`
- Legacy `v1.2.0-beta` is available through the version profile system.
- Custom profiles can be registered with `Bkash::extend()`.

## Routes

```env
BKASH_ROUTES_ENABLED=true
BKASH_ROUTE_PREFIX=bkash
BKASH_ADMIN_ENABLED=true
BKASH_WEBHOOKS_ENABLED=true
```

Callback redirect after a payment:

```env
BKASH_CALLBACK_REDIRECT=/
BKASH_CALLBACK_REDIRECT_FAILED=/checkout/failed
```

## Feature toggles

```env
BKASH_PAYMENTS_ENABLED=true
BKASH_REFUNDS_ENABLED=true
BKASH_AGREEMENTS_ENABLED=true
BKASH_RECURRING_ENABLED=true
BKASH_DYNAMIC_CHARGING_ENABLED=true
BKASH_PAYMENT_LINKS_ENABLED=true
```

Disabling a feature makes the matching service throw `BkashException` with code `FEATURE_DISABLED`.

> A package flag does **not** grant bKash server-side product access. The product must also be enabled on your merchant account.

## Persistence & logging

```env
BKASH_PERSIST_PAYMENTS=true

BKASH_LOGGING_ENABLED=true
BKASH_LOGGING_CHANNEL=stack
BKASH_LOG_DATABASE=false
```

- `BKASH_LOGGING_ENABLED` writes redacted request/response debug to your log channel.
- `BKASH_LOG_DATABASE` writes audit rows to `bkash_logs` (requires migration).
- Logging never breaks payment handling.

## HTTP client

```php
'http' => [
    'timeout' => 30,
    'retry' => 2,
    'retry_sleep_ms' => 200,
],
```

Retries apply only to `ConnectionException` and only to safe read endpoints. Money-movement calls are never blind-retried; `executeSafely()` queries instead.

## Token cache

```env
BKASH_CACHE_STORE=
BKASH_CACHE_PREFIX=bkash_token_
```

The package refreshes tokens shortly before expiry and enforces bKash's grant/refresh limit.
