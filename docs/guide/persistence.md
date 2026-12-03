---
title: Persistence
weight: 9
---

Persistence is optional. When enabled, the package records payments, refunds, agreements, webhooks and audit logs in your database.

## Enable

```env
BKASH_PERSIST_PAYMENTS=true
```

```bash
php artisan migrate
```

## Tables

| Table | Contents |
|---|---|
| `bkash_payments` | payment id, trx id, invoice, amount, status, raw response, timestamps |
| `bkash_refunds` | refund id, payment id, trx id, amount, status, raw response |
| `bkash_agreements` | agreement id, status, payer reference, raw response |
| `bkash_webhooks` | verified webhook payloads, message id, topic |
| `bkash_logs` | redacted API audit rows (opt-in) |

## Models

```php
use Nafiur\Bkash\Models\BkashPayment;
use Nafiur\Bkash\Models\BkashRefund;

BkashPayment::record($payment);
BkashRefund::record($refund);
```

`record()` upserts by bKash identifiers, so callbacks and queries are idempotent.

## Recover unresolved payments

```bash
php artisan bkash:sync-payments
```

Queries bKash for payments that are still `Initiated` and updates local state.

## Reconcile

```bash
php artisan bkash:reconcile
php artisan bkash:reconcile --export=storage/app/reconcile.csv
```

Compares stored payments with the live Query API and reports mismatches. Non-zero exit code on mismatch makes it scheduler-friendly.

## Migrating from another package

```bash
php artisan bkash:migrate-data --from=polashmahmud
```

Collision-safe table rename, key mapping and counts. See [Migrating](../reference/migrating).

## Retention

`raw` responses may contain customer data. Redaction covers secrets, not PII. Set your own retention/purge policy for `bkash_payments.raw`, `bkash_webhooks.payload` and `bkash_logs`.
