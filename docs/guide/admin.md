---
title: Admin Panel
weight: 10
---

An optional, publishable Blade admin UI. It is disabled by default.

## Enable

```env
BKASH_ADMIN_ENABLED=true
```

Open `/bkash/admin`. Authentication is required.

## Access control

The package registers a default `view-bkash-admin` gate:

1. if your app defines `canAccessBkashAdmin()`, that wins;
2. otherwise, a user with `is_admin = true` is allowed (if the column exists);
3. otherwise, any authenticated user is allowed.

**`is_admin` is optional** — projects without that column still work.

Re-define the gate in your app to take full control:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('view-bkash-admin', function ($user) {
    return $user->hasRole('finance');
});
```

The route middleware is `['web', 'auth', 'can:view-bkash-admin']`.

## Pages

- `/bkash/admin` — dashboard KPIs, 6-month inflow/outflow chart, latest payments.
- `/bkash/admin/payments` — searchable, status-filtered payments.
- `/bkash/admin/refunds` — refund history + approval-gated refund form.
- `/bkash/admin/agreements` — saved agreements + cancel.
- `/bkash/admin/recurring` — charge a saved agreement now + scheduling hint.
- `/bkash/admin/dynamic-charging` — service-fee payment form with live breakdown.
- `/bkash/admin/webhooks` — verified webhook log.
- `/bkash/admin/logs` — redacted request audit, failed filter.
- `/bkash/admin/health` — credentials, mode, API version, feature flags, live token check.

## Customize

```bash
php artisan vendor:publish --tag=bkash-views
```

The layout uses `@yield` and partials, so you can restyle it without touching package code.

## Feature flags

Disabling a product removes its admin actions and shows a notice. The UI never bypasses the service-level guardrails: refunds still go through `refundIfEligible()`.
