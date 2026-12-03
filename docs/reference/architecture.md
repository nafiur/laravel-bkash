---
title: Architecture
weight: 3
---

## Target Stack

- **PHP**: 8.2+
- **Laravel**: 10/11/12
- **HTTP**: Laravel HTTP client
- **Testing**: Pest/PHPUnit + Orchestra Testbench
- **Static analysis**: Larastan/PHPStan
- **Style**: Laravel Pint

## High-Level Design

```text
Laravel App
   │
   ├── Bkash Facade / BkashManager
   │      ├── account('default')
   │      ├── withCredentials(...)
   │      └── services: payment/refund/agreement/webhook/payout
   │
   ├── Services (domain logic)
   │      ├── PaymentService
   │      ├── RefundService
   │      ├── AgreementService
   │      ├── AuthCaptureService
   │      └── WebhookService
   │
   ├── Client Layer
   │      ├── BkashHttpClient (base URL, headers, retries, logging)
   │      └── TokenManager (grant/refresh/cache/lock)
   │
   ├── DTOs / Enums / Exceptions / Events
   │
   └── Optional Laravel integrations
          ├── routes/bkash.php
          ├── Controllers
          ├── Middleware
          ├── Migrations/Models
          └── Artisan commands
```

## Actual / Target Directory Structure

```text
laravel-bkash/
├── art/banner.png
├── config/bkash.php
├── routes/bkash.php
├── CHANGELOG.md
├── src/
│   ├── BkashManager.php
│   ├── BkashServiceProvider.php
│   ├── Client/
│   │   ├── AbstractVersionProfile.php
│   │   ├── BkashHttpClient.php
│   │   ├── TokenManager.php
│   │   ├── VersionProfile.php
│   │   ├── VersionRegistry.php
│   │   └── Versions/
│   │       ├── V1_2Beta.php
│   │       └── V2.php
│   ├── Console/
│   │   ├── BkashHealthCommand.php
│   │   └── BkashInstallCommand.php
│   ├── DTOs/
│   │   ├── AgreementResponse.php
│   │   ├── PaymentResponse.php
│   │   └── RefundResponse.php
│   ├── Events/
│   │   ├── AgreementCreated.php
│   │   ├── AgreementExecuted.php
│   │   ├── PaymentCreated.php
│   │   └── PaymentExecuted.php
│   ├── Exceptions/
│   │   ├── BkashAgreementException.php
│   │   ├── BkashAuthException.php
│   │   ├── BkashException.php
│   │   ├── BkashPaymentException.php
│   │   └── BkashRefundException.php
│   ├── Facades/Bkash.php
│   ├── Http/
│   │   ├── Controllers/BkashCallbackController.php
│   │   └── Middleware/         # planned (Webhook verification)
│   └── Services/
│       ├── AgreementService.php
│       ├── PaymentService.php
│       ├── RefundService.php
│       ├── AuthCaptureService.php # planned
│       ├── PayoutService.php      # planned
│       └── WebhookService.php     # planned
└── tests/
```

## Core Components

### BkashManager
- Resolves configured accounts.
- Allows runtime credentials for multi-tenant apps.
- Exposes service entry points.

### TokenManager
- Calls grant/refresh endpoints.
- Stores token in cache with expiry buffer.
- Uses `Cache::lock()` to prevent concurrent token storms.
- Tracks refresh token lifecycle.
- Clears/retries once on auth failure.

### BkashHttpClient
- Builds base URL by environment and API version.
- Adds headers: `Authorization`, `X-App-Key`, `Content-Type`.
- Handles timeout (`http.timeout`) + safe retry (`http.retry`/`retry_sleep_ms`): retry only `ConnectionException`, only non-money-movement endpoints; payment create/execute/capture/void, agreement.*, refund never blind-retried; execute timeout -> `executeSafely` query fallback; `retry` responses + 401 handling.
- Redacts sensitive fields in logs.
- Converts API failures into typed exceptions.

### Services
- **PaymentService**: `create`, `execute`, `executeSafely`, `query`, `search`.
- **RefundService**: `refund` (with duplicate guard), `status`.
- **AgreementService**: `create`, `execute`, `status`, `cancel`, `charge`, `executeCharge`, `executeChargeSafely`.
- **AuthCaptureService** *(planned)*: authorize/capture/void flows.
- **WebhookService** *(planned)*: verify signature, parse payload, dispatch event.
- **PayoutService** *(planned)*: B2C/B2B disbursement flows.

## Payment Lifecycle

```mermaid
sequenceDiagram
    participant App
    participant Bkash
    participant Token as TokenManager
    participant API as bKash v2 API

    App->>Bkash: payment()->create(data)
    Bkash->>Token: getToken()
    Token->>API: grant/refresh (if needed)
    API-->>Token: id_token
    Bkash->>API: POST /payment/create
    API-->>Bkash: paymentId + bkashURL
    Bkash-->>App: PaymentResponse
    App->>API: Redirect user to bkashURL
    API-->>App: callback status/paymentID
    App->>Bkash: payment()->execute(paymentId)
    alt execute timeout
        App->>Bkash: payment()->query(paymentId)
    end
    Bkash-->>App: completed/failed result
```

## Configuration Shape

```php
return [
    'default' => env('BKASH_ACCOUNT', 'default'),
    'sandbox' => env('BKASH_SANDBOX', true),
    'api_version' => env('BKASH_API_VERSION', 'v2'),

    'accounts' => [
        'default' => [
            'app_key' => env('BKASH_APP_KEY'),
            'app_secret' => env('BKASH_APP_SECRET'),
            'username' => env('BKASH_USERNAME'),
            'password' => env('BKASH_PASSWORD'),
            'callback_url' => env('BKASH_CALLBACK_URL'),
        ],
    ],

    'cache' => [
        'store' => env('BKASH_CACHE_STORE'),
        'prefix' => 'bkash_token_',
        'ttl_buffer_seconds' => 300,
    ],

    'http' => [
        'timeout' => 30,
        'retry' => 2,
        'retry_sleep_ms' => 200,
    ],

    'routes' => [
        'enabled' => true,
        'prefix' => 'bkash',
        'middleware' => ['web'],
        'webhook_middleware' => ['api'],
    ],

    'features' => [
        'persist_payments' => false,
        'log_requests' => false,
    ],
];
```

## Data Persistence (Optional)

For production reconciliation, provide publishable migrations:

- `bkash_payments`: payment_id, agreement_id, trx_id, invoice, amount, currency, intent, status, payer_reference, customer_msisdn, raw_response, timestamps.
- `bkash_refunds`: payment_id, original_trx_id, refund_trx_id, amount, status, reason, sku, completed_at, raw_response.
- `bkash_webhook_events`: event_id, type, signature_valid, payload, processed_at, status.

## Testing Strategy

- **Unit tests**: TokenManager, DTO mapping, exception mapping, signature verification.
- **Feature tests**: service calls with `Http::fake()`, callback flow, webhook flow.
- **Contract tests**: v2 request payload shape and required fields.
- **Optional sandbox tests**: guarded by env credentials; never run in default CI.
