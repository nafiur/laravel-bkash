---
title: Artisan commands
weight: 1
---

| Command | Purpose |
|---|---|
| `bkash:install` | Publish config, routes and migrations; print a setup checklist. |
| `bkash:health` | Validate credentials; add `--live` for a real token grant. |
| `bkash:sync-payments` | Query unresolved payments and update local state. |
| `bkash:reconcile` | Compare stored payments with bKash; `--export` writes CSV. |
| `bkash:webhook-simulate` | Dispatch a sample `WebhookReceived` locally. |
| `bkash:migrate-data` | Import data from another bKash package. |
| `bkash:production-check` | Read-only production hardening audit. |

## Health

```bash
php artisan bkash:health
php artisan bkash:health --live
```

## Sync

```bash
php artisan bkash:sync-payments
```

Useful after downtime or when callbacks were missed.

## Reconcile

```bash
php artisan bkash:reconcile
php artisan bkash:reconcile --export=storage/app/reconcile.csv
```

Exit code is non-zero when a mismatch is found, so it can run from a scheduler with alerting.

## Production check

```bash
php artisan bkash:production-check
```

Checks sandbox mode, HTTPS callback, persistence, logging, feature flags and scheduling hints. It is advisory and always exits 0.

## Scheduling example

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('bkash:sync-payments')->everyFifteenMinutes();
Schedule::command('bkash:reconcile')->dailyAt('03:00');
```
