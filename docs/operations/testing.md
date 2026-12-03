---
title: Testing
weight: 4
---

## `Bkash::fake()`

Swap the HTTP transport for canned responses while keeping real services, validation, guards and events:

```php
use Nafiur\Bkash\Facades\Bkash;

Bkash::fake();

$payment = Bkash::payment()->create([
    'amount' => 500,
    'invoice' => 'INV-TEST',
    'callbackURL' => 'https://example.com/callback',
]);

Bkash::assertCalled('payment.create');
Bkash::assertNothingSent();
```

## Scenarios

```php
Bkash::fake()->withResponse('payment.execute', [
    'statusCode' => '0000',
    'transactionStatus' => 'Completed',
    'trxID' => 'TRX123',
]);

Bkash::fake()->failWith('payment.execute', '2062');
```

## Assertions

```php
Bkash::assertCalled('payment.create');
Bkash::assertNotCalled('refund.create');
Bkash::assertExecuted('TR001');
```

## Raw `Http::fake()`

If you prefer Laravel's HTTP fake, remember the leading `*` in URL patterns:

```php
Http::fake([
    '*grant-token' => Http::response([
        'statusCode' => '0000',
        'id_token' => 'token',
        'expires_in' => 3600,
    ]),
    '*payment/create' => Http::response([
        'statusCode' => '0000',
        'paymentID' => 'TR001',
        'bkashURL' => 'https://sandbox.bka.sh/checkout/TR001',
        'transactionStatus' => 'Initiated',
    ]),
]);
```

## Webhook tests

The package ships cryptographically signed fixtures and a helper to serve the SNS certificate. See `tests/Pest.php` in the package for `signedEnvelope()` and `serveWebhookCert()`.

## Package test suite

```bash
composer test
vendor/bin/pint --test
vendor/bin/phpstan analyse --no-progress
```

The suite covers payments, refunds, agreements, recurring, dynamic charging, webhooks, persistence, admin access and feature toggles.
