---
title: Quick start
weight: 4
---

This is the full happy path: create → redirect → callback → execute.

## 1. Create the payment

```php
use Nafiur\Bkash\Facades\Bkash;

$payment = Bkash::payment()->create([
    'amount' => 500,
    'invoice' => 'INV-1001',
    'callbackURL' => route('bkash.callback'),
]);

return redirect($payment->bkashUrl());
```

Store the `paymentID` against your order before redirecting:

```php
$order->update([
    'bkash_payment_id' => $payment->paymentId(),
]);
```

## 2. Handle the callback

bKash redirects the customer back with `paymentID` and `status` query parameters. **Do not trust the status parameter** — confirm it with bKash:

```php
use Nafiur\Bkash\Facades\Bkash;

Route::get('/bkash/callback', function () {
    $payment = Bkash::payment()->executeSafely(request('paymentID'));

    if (! $payment->isCompleted()) {
        return redirect('/checkout/failed');
    }

    // Fulfil the order using your own invoice reference.
    $order = Order::where('bkash_payment_id', $payment->paymentId())->firstOrFail();

    if ($order->bkash_trx_id !== $payment->trxId()) {
        $order->update([
            'paid_at' => now(),
            'bkash_trx_id' => $payment->trxId(),
        ]);
    }

    return redirect('/checkout/success');
});
```

`executeSafely()` handles:

- execute timeouts → queries the payment;
- already-completed errors (`2062`, `2068`, `2117`, `2119`) → queries and returns the final state;
- duplicate callbacks → idempotent result.

## 3. Or use the package callback route

With `BKASH_ROUTES_ENABLED=true`, the package registers a callback route that executes safely and redirects with flash data:

```env
BKASH_CALLBACK_REDIRECT=/checkout/success
BKASH_CALLBACK_REDIRECT_FAILED=/checkout/failed
```

## 4. Listen to events

```php
use Nafiur\Bkash\Events\PaymentExecuted;

Event::listen(PaymentExecuted::class, function (PaymentExecuted $event) {
    // $event->payment is a PaymentResponse
});
```

## 5. Test without bKash

```php
use Nafiur\Bkash\Facades\Bkash;

Bkash::fake();

$payment = Bkash::payment()->create([...]);

Bkash::assertCalled('payment.create');
```

## Next

- [Payments](./guide/payments)
- [Refunds](./guide/refunds)
- [Webhooks](./guide/webhooks)
