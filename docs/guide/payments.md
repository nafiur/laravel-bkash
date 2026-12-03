---
title: Payments
weight: 1
---

## Create

```php
$payment = Bkash::payment()->create([
    'amount' => 500,
    'invoice' => 'INV-1001',
    'callbackURL' => route('bkash.callback'),
    'payerReference' => 'customer-42', // optional
]);
```

`amount`, `invoice` and `callbackURL` are required. `payerReference` is optional; bKash rejects a blank value, so the package trims it and falls back to the invoice.

The response is a `PaymentResponse`:

```php
$payment->paymentId();
$payment->bkashUrl();
$payment->amount();
$payment->status();        // alias of transactionStatus()
$payment->isInitiated();
$payment->isCompleted();
$payment->toArray();       // raw response
```

## Execute

```php
$payment = Bkash::payment()->execute($paymentId);
```

Execute **once** per payment. On timeout or a network failure, do not retry blindly — use `executeSafely()`:

```php
$payment = Bkash::payment()->executeSafely($paymentId);
```

It recovers from:

- connection timeout / transport failure → Query;
- already-completed error codes `2062`, `2068`, `2117`, `2119` → Query;
- any state where the payment may already have moved money.

## Query

```php
$payment = Bkash::payment()->query($paymentId);
```

Use Query for reconciliation and for any ambiguous callback state.

## Search

```php
$result = Bkash::payment()->search('TR0011ABC');
```

Search by bKash `trxID` to find a transaction that your app did not store.

## Auth & Capture

Reserve funds now, capture later:

```php
$payment = Bkash::payment()->create([
    'amount' => 500,
    'invoice' => 'INV-1002',
    'callbackURL' => route('bkash.callback'),
    'intent' => 'authorization',
]);

// After the customer approves:
$payment = Bkash::payment()->executeSafely($paymentId);

// Capture or release:
Bkash::payment()->capture($paymentId, 500);
Bkash::payment()->void($paymentId);
```

Capture/void require the Auth & Capture product on your merchant account.

## Errors

Every API error throws a `BkashException` subclass with:

```php
try {
    Bkash::payment()->execute($paymentId);
} catch (\Nafiur\Bkash\Exceptions\BkashException $e) {
    $e->errorCode();     // bKash statusCode
    $e->getMessage();
    $e->context();       // endpoint, correlation id, redacted payload
}
```

## Persistence

With `BKASH_PERSIST_PAYMENTS=true`, created/executed payments are recorded automatically. You can also record manually:

```php
use Nafiur\Bkash\Models\BkashPayment;

BkashPayment::record($payment);
```
