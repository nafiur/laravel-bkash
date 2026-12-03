---
title: Production
weight: 2
---

## Go-live checklist

- [ ] Live bKash merchant account (not sandbox).
- [ ] `BKASH_SANDBOX=false`.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `BKASH_CALLBACK_URL` is HTTPS and reachable.
- [ ] Products enabled on the merchant account: Payments, Refunds, Agreements, Recurring, Dynamic Charging (as needed).
- [ ] Migrations run and `BKASH_PERSIST_PAYMENTS=true`.
- [ ] Queue worker and scheduler are running.
- [ ] Logging/audit retention policy is defined.
- [ ] `php artisan bkash:production-check` is clean.
- [ ] `php artisan bkash:health --live` succeeds with production keys.

## Environment

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com

BKASH_SANDBOX=false
BKASH_APP_KEY=
BKASH_APP_SECRET=
BKASH_USERNAME=
BKASH_PASSWORD=
BKASH_CALLBACK_URL="${APP_URL}/bkash/callback"

BKASH_PERSIST_PAYMENTS=true
BKASH_WEBHOOKS_ENABLED=true
BKASH_LOGGING_ENABLED=true
BKASH_LOG_DATABASE=true
```

Publish a starting point:

```bash
php artisan vendor:publish --tag=bkash-env
```

## Money-movement safety

- Execute is never retried blindly; `executeSafely()` queries instead.
- Refunds require `sku` + `reason` and a 10-minute duplicate guard.
- Staff refunds should use `refundIfEligible()`.
- Callbacks are confirmed via Execute/Query, not trusted from query params.
- Webhooks are verified (SNS signature + host pinning + replay protection).

## Monitoring

- Alert on repeated payment failures.
- Alert on webhook signature failures (`WebhookFailed`).
- Alert on token grant/refresh limit hits.
- Run `bkash:reconcile` daily and alert on mismatch.
- Track unresolved (`Initiated`) payments older than 15 minutes.

## Rollback

If you must disable a product, set its feature flag to `false` and redeploy. The service throws `FEATURE_DISABLED` instead of calling bKash. Do not delete `bkash_*` tables during an incident; they are your audit trail.
