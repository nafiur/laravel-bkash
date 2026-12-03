---
title: Refunds
weight: 2
---

## Refund a payment

```php
$refund = Bkash::refund()->refund([
    'paymentID' => $paymentId,
    'amount' => 100,
    'trxID' => $trxId,
    'sku' => 'SKU-1001',
    'reason' => 'Customer returned the item',
]);
```

`sku` and `reason` are required by bKash and by this package.

## Duplicate protection

A second refund for the same payment within **10 minutes** is rejected locally (`DUPLICATE_WINDOW_MINUTES`). This prevents accidental double refunds from double-clicks or retries.

## Eligibility

Check the rules before calling bKash:

```php
$eligibility = Bkash::refund()->eligibility($paymentId);

if (! $eligibility->isEligible()) {
    // $eligibility->reasons()
}
```

Checks include:

- payment is `Completed`;
- refundable amount remains;
- 60-day refund window;
- maximum 10 partial refunds;
- duplicate refund window.

## Approval gate (recommended for staff UI)

```php
try {
    $refund = Bkash::refund()->refundIfEligible($paymentId, [
        'amount' => 100,
        'trxID' => $trxId,
        'sku' => 'SKU-1001',
        'reason' => 'Customer returned the item',
    ]);
} catch (\Nafiur\Bkash\Exceptions\BkashException $e) {
    if ($e->errorCode() === 'NOT_ELIGIBLE') {
        // Show $e->context()['reasons'] to the support agent.
    }
}
```

`refundIfEligible()` runs the live checks first and **never sends an ineligible refund to bKash**. This is the safe default for any staff-facing refund form.

## Status

```php
$status = Bkash::refund()->status($paymentId, $trxId);
```

Returns the full partial-refund history for the transaction.

## Persistence

Successful refunds are stored in `bkash_refunds` when persistence is enabled. Failed refunds are never stored as successful.
