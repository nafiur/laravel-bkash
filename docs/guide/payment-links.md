---
title: Payment Links
weight: 8
---

Share a signed, expiring invoice link with a customer. They open a hosted pay page and confirm the payment.

## Enable

```env
BKASH_PAYMENT_LINKS_ENABLED=true
```

## Create a link

```php
$url = Bkash::paymentLink()->create([
    'amount' => 500,
    'invoice' => 'INV-4001',
    'name' => 'Optional Customer Name',
    'expires_at' => now()->addDays(3), // default: 7 days
]);
```

Send `$url` by SMS, email or WhatsApp.

## Behaviour

- Links are **signed** and **expiring**.
- Invalid or expired links return **410 Gone**.
- The hosted page creates the bKash payment and redirects the customer.
- After payment, the customer returns to your configured redirect.

## Customize the views

```bash
php artisan vendor:publish --tag=bkash-views
```

Edit the published payment-link views in `resources/views/vendor/bkash`.

## Feature flag

`BKASH_PAYMENT_LINKS_ENABLED` controls the package routes and pay page. When disabled, the page returns 404. The `Bkash::paymentLink()` factory remains available so you can build your own UI.

## Security

Treat the link as a bearer token: anyone with the URL can pay the invoice. Set a short expiry for sensitive invoices and never expose links in public logs.
