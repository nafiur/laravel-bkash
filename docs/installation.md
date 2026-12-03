---
title: Installation
weight: 2
---

## 1. Install the package

```bash
composer require nafiur/laravel-bkash
```

Laravel auto-discovers the service provider and the `Bkash` facade.

## 2. Run the installer

```bash
php artisan bkash:install
```

The installer publishes the config, routes and migrations, then prints a checklist.

Prefer to publish individually?

```bash
php artisan vendor:publish --tag=bkash-config
php artisan vendor:publish --tag=bkash-routes
php artisan vendor:publish --tag=bkash-migrations
php artisan vendor:publish --tag=bkash-views      # admin + payment-link views
php artisan vendor:publish --tag=bkash-stubs      # listener + notification examples
php artisan vendor:publish --tag=bkash-env        # .env.production.example
```

## 3. Add credentials

```env
BKASH_SANDBOX=true

BKASH_APP_KEY=your_app_key
BKASH_APP_SECRET=your_app_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password

BKASH_CALLBACK_URL="${APP_URL}/bkash/callback"
```

Use the credentials bKash issued for **your** merchant account. Sandbox keys never work in production.

## 4. Run migrations (optional)

Persistence is opt-in, but recommended:

```env
BKASH_PERSIST_PAYMENTS=true
```

```bash
php artisan migrate
```

Migrations are guarded with `Schema::hasTable()`, so they are safe in existing databases.

## 5. Check the connection

```bash
php artisan bkash:health --live
```

This validates the configuration and performs a real token grant. Remove `--live` for an offline config check.

## 6. Enable the callback route

The package registers `POST /bkash/callback` (configurable). Add it to bKash as your callback URL, or pass `callbackURL` per payment:

```php
Bkash::payment()->create([
    // ...
    'callbackURL' => route('bkash.callback'),
]);
```

The callback is confirmed through Execute/Query — never trusted blindly.

## Next

- [Configuration](./configuration)
- [Quick start](./quick-start)
