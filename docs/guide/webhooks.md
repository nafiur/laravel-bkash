---
title: Webhooks
weight: 7
---

bKash can send asynchronous transaction notifications to your app. The package verifies them before dispatching events.

## Enable

```env
BKASH_WEBHOOKS_ENABLED=true
BKASH_WEBHOOK_URL="${APP_URL}/bkash/webhook"
```

Register the URL in your bKash merchant portal.

## Verification

The receiver performs:

- **SNS signature verification** against the bKash certificate;
- **trusted host pinning** for the certificate URL;
- **MessageId replay protection**;
- JSON validation and topic checks.

Rejected notifications are never stored and dispatch `WebhookFailed`.

## Events

```php
use Nafiur\Bkash\Events\WebhookFailed;
use Nafiur\Bkash\Events\WebhookReceived;

Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
    // $event->payload
});

Event::listen(WebhookFailed::class, function (WebhookFailed $event) {
    // alert your team
});
```

## Persistence

Verified webhooks are stored in `bkash_webhooks` when persistence is enabled. Rejected webhooks are not stored.

## Simulate locally

```bash
php artisan bkash:webhook-simulate
```

This dispatches a sample `WebhookReceived` so you can develop listeners without bKash.

## Important

A webhook is a notification, not a source of truth. If the payload is ambiguous, confirm the transaction with `Bkash::payment()->query()` before fulfilling an order.
