---
title: Agreements
weight: 3
---

An agreement binds a customer's bKash wallet so you can charge it later without a new checkout. This is the foundation for recurring payments.

## Create an agreement

```php
$agreement = Bkash::agreement()->create([
    'callbackURL' => route('bkash.agreement.callback'),
    'payerReference' => 'customer-42',
]);
```

Redirect the customer to `$agreement->bkashUrl()`.

## Execute the agreement

bKash sends `agreementId` to your callback. Execute with that ID:

```php
$agreement = Bkash::agreement()->execute($agreementId);
```

> `POST /agreement/execute` takes **`agreementId`**, not `paymentID`. The package follows the official contract.

## Query and cancel

```php
$status = Bkash::agreement()->status($agreementId);

Bkash::agreement()->cancel($agreementId);
```

## Charge against a saved agreement

```php
$payment = Bkash::agreement()->charge([
    'agreementID' => $agreementId,
    'amount' => 500,
    'invoice' => 'SUB-1001',
    'payerReference' => 'customer-42',
]);

return redirect($payment->bkashUrl());
```

After the customer approves, execute safely:

```php
$payment = Bkash::agreement()->executeChargeSafely($paymentId);
```

`executeCharge()` is also available when you want to handle the response yourself.

## Safe execution

`executeChargeSafely()` behaves like `PaymentService::executeSafely()`:

- queries on timeout;
- recovers from already-completed codes `2062`, `2068`, `2117`, `2119`;
- never retries a charge blindly.

## Persistence

Executed agreements are stored in `bkash_agreements` when persistence is enabled.

## Caveat

A true "no approval at all" recurring debit depends on bKash's **Recurring Payment** product being enabled for your merchant account. The package implements the API flow; product enablement is bKash-side.
