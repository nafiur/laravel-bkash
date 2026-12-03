---
title: Security
weight: 3
---

## Principles

- Secrets live in `.env` only.
- SSL verification is always on; there is no "disable TLS" switch.
- Money movement is never retried blindly.
- Callbacks and webhooks are verified server-to-server.
- Logs redact secrets; audit logs are opt-in.

## Callback trust

A callback's `status` query parameter is **not** proof of payment. Always resolve the final state with Execute or Query:

```php
$payment = Bkash::payment()->executeSafely($paymentId);

if (! $payment->isCompleted()) {
    abort(402);
}
```

Verify the amount and invoice against your own order before fulfilling.

## Webhook trust

The receiver verifies the SNS signature against the bKash certificate, pins the certificate host, and rejects replayed `MessageId`s. Invalid notifications are never stored.

## Refund guardrails

- `sku` and `reason` required.
- 10-minute duplicate refund window.
- 60-day refund window, max refundable amount, max 10 partial refunds.
- `refundIfEligible()` checks the live APIs before sending anything.

## Token safety

- Tokens are cached per account/credential set.
- A cache lock prevents concurrent grants.
- Grant/refresh is rate-limited to bKash's 2-per-hour rule.
- `401` triggers one token refresh and one retry.

## HTTP retry policy

`http.retry` retries only `ConnectionException` and only safe read endpoints. `payment.create/execute/capture/void`, `agreement.*`, `agreementPayment.*` and `refund.create` are never retried automatically.

## Logging

- `BKASH_LOGGING_ENABLED` → redacted debug lines with a correlation ID.
- `BKASH_LOG_DATABASE` → `bkash_logs` audit rows.
- `app_secret`, `password`, `id_token`, `refresh_token` are never written.
- A logging failure never breaks a payment.

## PII

`raw` responses may contain customer data. Redaction covers secrets, not PII. Define retention and purge policies for `bkash_payments.raw`, `bkash_webhooks.payload` and `bkash_logs`.

## Reporting a vulnerability

Please email the maintainer instead of opening a public issue. See `SECURITY.md` in the package repository.
