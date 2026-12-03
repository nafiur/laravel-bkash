---
title: Migrating
weight: 4
---

Moving to `nafiur/laravel-bkash` from another bKash package — or upgrading — **and keeping your existing data**.

## From another Laravel bKash package

Common starting points: `theihasan/laravel-bkash`, `polashmahmud/bkash`, `karim007/laravel-bkash-tokenize`, `mahedi250/bkash` (mahedihsl/bkash).

### What each package stores

| Package | Own DB tables | Migration supported |
|---|---|---|
| `theihasan/laravel-bkash` (`Ihasan\Bkash`) | `bkash_payments`, `bkash_refunds` (prefixable `bkash_`) | `--from=theihasan` |
| `polashmahmud/bkash` | `bkashes` (camelCase columns) | `--from=polashmahmud` |
| `karim007/laravel-bkash-tokenize` (`Karim007\LaravelBkashTokenize`) | none | nothing to migrate |
| `mahedi250/bkash` (`Mahedi250\Bkash`, mahedihsl/bkash) | none | nothing to migrate |

### Steps

```bash
# 1) back up!
mysqldump app_db > backup.sql

# 2) swap packages
composer remove theihasan/laravel-bkash      # or karim007/... mahedi250/... polashmahmud/...
composer require nafiur/laravel-bkash
php artisan vendor:publish --tag=bkash-config
php artisan vendor:publish --tag=bkash-migrations

# 3) one-command data migration (skip for karim007 / mahedi250)
php artisan bkash:migrate-data --from=theihasan       # or --from=polashmahmud
# add --force to skip the backup confirmation
```

The `bkash:migrate-data` command:

1. **Handles table-name collisions** — `theihasan` uses the same `bkash_payments`/`bkash_refunds` names; source tables are renamed to `*_old` first
2. **Creates our schema** directly (immune to migration-record collisions in the `migrations` table)
3. **Copies + maps keys**, chunked `updateOrInsert`: `paymentID→payment_id`, `trxID→trx_id`, `transactionStatus→transaction_status`, `customerMsisdn→payer_account`, `original_trx_id→trx_id`, `merchantInvoiceNumber→merchant_invoice_number`, camelCase→snake_case
4. **Verifies counts**; rows with empty `payment_id`/`refund_trx_id` are skipped
5. **Never drops source tables** — review, then `DROP TABLE bkash_payments_old;` yourself

### Code changes

```php
// namespace
// use Ihasan\Bkash\Facades\Bkash;   →   use Nafiur\Bkash\Facades\Bkash;

// theihasan API → ours
Bkash::createPayment($d)  -> Bkash::payment()->create($d);
Bkash::executePayment($id)  -> Bkash::payment()->executeSafely($id);   // recommended!
Bkash::queryPayment($id)  -> Bkash::payment()->query($id);
Bkash::refundPayment($d)  -> Bkash::refund()->refundIfEligible($d);  // recommended! + sku + reason
```

Check your old package's own config key-names and map to ours:

```env
BKASH_SANDBOX=true
BKASH_APP_KEY=...
BKASH_APP_SECRET=...
BKASH_USERNAME=...
BKASH_PASSWORD=...
BKASH_CALLBACK_URL=https://your-app.com/bkash/callback
# URLs: BKASH_SANDBOX_URL / BKASH_PRODUCTION_URL (aliases SANDBOX_BASE_URL / LIVE_BASE_URL)
```

### Verify

```bash
php artisan bkash:health --live      # credentials + real token
php artisan bkash:reconcile          # stored vs live bKash state!
php artisan test
php artisan cache:clear
```

Then test on **sandbox**, then go to production (`BKASH_SANDBOX=false`, real merchant credentials).

## Upgrading within laravel-bkash

See [Changelog](../changelog) + [Upgrading](../upgrading). Re-publish config/migrations after upgrading; new keys have safe defaults.

## Handy new safety on switch

Adopt `Bkash::payment()->executeSafely()`, `Bkash::refund()->refundIfEligible()`, SNS-verified webhooks, `Bkash::fake()` for your tests, `/bkash/admin` panel, `bkash:reconcile`, `bkash_logs` audit, `Bkash::withCredentials()` — see the [introduction](../introduction).
