---
title: Auth & Capture
weight: 6
---

Auth & Capture reserves funds on the customer's wallet and captures them later.

## Create an authorization

```php
$payment = Bkash::payment()->create([
    'amount' => 500,
    'invoice' => 'INV-3001',
    'callbackURL' => route('bkash.callback'),
    'intent' => 'authorization',
]);
```

## Execute

```php
$payment = Bkash::payment()->executeSafely($paymentId);

if ($payment->isCompleted()) {
    // Funds are authorized and ready to capture.
}
```

## Capture

```php
Bkash::payment()->capture($paymentId, 500);
```

You may capture less than the authorized amount, depending on your bKash product configuration.

## Void

```php
Bkash::payment()->void($paymentId);
```

Void releases the authorization. Use it when the order is cancelled before capture.

## Caveats

- Auth & Capture must be enabled on your merchant account.
- Authorization expiry and partial capture rules are bKash-side.
- Always confirm the final state with Query before fulfilling an order.
