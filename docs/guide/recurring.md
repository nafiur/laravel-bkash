---
title: Recurring
weight: 4
---

Recurring payments reuse a saved agreement and charge it on a schedule you control.

## Charge now

```php
$payment = Bkash::recurring()->charge([
    'agreementID' => $agreementId,
    'amount' => 500,
    'invoice' => 'SUB-2026-01',
    'payerReference' => 'customer-42',
]);
```

## Charge and execute safely

```php
$payment = Bkash::recurring()->chargeScheduled([
    'agreementID' => $agreementId,
    'amount' => 500,
    'invoice' => 'SUB-2026-01',
]);
```

`chargeScheduled()` creates the payment-with-agreement and then calls `executeChargeSafely()`.

## Schedule it in your app

The package does not run a scheduler. Use Laravel's scheduler with your own idempotency key:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    foreach (Subscription::due()->get() as $subscription) {
        Bkash::recurring()->chargeScheduled([
            'agreementID' => $subscription->bkash_agreement_id,
            'amount' => $subscription->amount,
            'invoice' => $subscription->nextInvoiceNumber(),
        ]);
    }
})->dailyAt('02:00');
```

Make the job idempotent: one invoice per billing period, and check the local payment state before charging again.

## What the package guarantees

- safe execution and query fallback;
- already-completed recovery;
- agreement ownership and amount validation;
- persistence and events when enabled.

## What bKash controls

- whether the merchant account has the **Recurring Payment** product;
- whether subsequent debits require customer approval;
- settlement timing and fees.

Confirm both with your bKash relationship manager before launching a subscription product.
