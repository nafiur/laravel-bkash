---
title: Introduction
weight: 1
---

A production-minded bKash **Tokenized Checkout v2** integration for Laravel. It handles the parts that are easy to get wrong: token caching, safe execution, refund guardrails, webhook verification, persistence, reconciliation and an optional admin panel.

```php
use Nafiur\Bkash\Facades\Bkash;

$payment = Bkash::payment()->create([
    'amount' => 500,
    'invoice' => 'INV-1001',
    'callbackURL' => route('bkash.callback'),
]);

return redirect($payment->bkashUrl());
```

## What is included

- **Payments** — create, execute, query, search, auth & capture (`capture` / `void`).
- **Safe execution** — `executeSafely()` recovers from timeouts and already-completed errors by querying bKash.
- **Refunds** — full/partial refunds, live eligibility checks and an approval gate (`refundIfEligible()`).
- **Agreements** — create, execute, query, cancel and charge against a saved agreement.
- **Recurring** — schedule saved-agreement charges safely (Laravel scheduler friendly).
- **Dynamic Charging** — service-fee engine (fixed, percentage, slab) plus sub-merchant TLV metadata.
- **Webhooks** — SNS signature verification, certificate host pinning, replay protection and events.
- **Persistence** — optional `bkash_payments`, `bkash_refunds`, `bkash_agreements`, `bkash_webhooks`, `bkash_logs`.
- **Operations** — `bkash:health`, `bkash:sync-payments`, `bkash:reconcile`, `bkash:production-check`.
- **Admin panel** — publishable premium Blade UI for payments, refunds, agreements, recurring, dynamic charging, webhooks and request logs.
- **Testing** — `Bkash::fake()` with canned scenarios and assertions.

## Requirements

- PHP **8.2+**
- Laravel **10, 11, 12 or 13**
- A bKash merchant account with Tokenized Checkout enabled
- HTTPS callback URL in production

## Where to go next

- [Installation](./installation) — install, publish and configure.
- [Quick start](./quick-start) — create your first payment end to end.
- [Payments](./guide/payments) — the full payment API.
- [Production](./operations/production) — go-live checklist.
- [Security](./operations/security) — how the package protects money movement.
