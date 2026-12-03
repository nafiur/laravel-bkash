# Production Hardening — How To

Step-by-step to take an app using `nafiur/laravel-bkash` to production safely. Works on **any** Laravel app; **nothing here requires `is_admin`**.

## 1. Install + publish

```bash
composer require nafiur/laravel-bkash

php artisan vendor:publish --tag=bkash-config       # config/bkash.php
php artisan vendor:publish --tag=bkash-migrations   # bkash_* tables
php artisan vendor:publish --tag=bkash-env          # .env.production.example template
php artisan migrate --force
```

## 2. Production environment (`.env.production`, never commit `.env`)

Start from published `.env.production.example`, then set:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-app.com
APP_KEY=...                     # php artisan key:generate
SESSION_SECURE_COOKIE=true

CACHE_STORE=redis               # durable cache + token locks
QUEUE_CONNECTION=redis          # run `php artisan queue:work`
SESSION_DRIVER=redis

# bKash PRODUCTION merchant (NOT sandbox keys!)
BKASH_SANDBOX=false
BKASH_API_VERSION=v2
BKASH_APP_KEY=...
BKASH_APP_SECRET=...
BKASH_USERNAME=...
BKASH_PASSWORD=...
BKASH_CALLBACK_URL=https://your-app.com/bkash/callback
BKASH_PRODUCTION_URL=https://tokenized.pay.bka.sh

BKASH_PERSIST_PAYMENTS=true
BKASH_WEBHOOKS_ENABLED=true
BKASH_LOGGING_ENABLED=true
BKASH_LOG_DATABASE=true
BKASH_ADMIN_ENABLED=true
```

`.env*` must be gitignored; secrets stay out of VCS.

## 3. Admin access (`/bkash/admin`)

```php
// config/bkash.php
'admin' => ['middleware' => ['web', 'auth', 'can:view-bkash-admin']],
```

- **`auth` is provided by your app** — scaffold login (`php artisan make:auth`, Breeze, Fortify, or your own); without it `/bkash/admin` → `302 /login`. No `/login` route = `RouteNotFoundException`, add one.
- **`view-bkash-admin` gate is auto-registered by the package**; you don't need `Gate::define`. Order: `canAccessBkashAdmin()` → `is_admin` → any-authenticated.
- **Project has no `is_admin` column?** Nothing to do — no migration, no error; any logged-in user passes. Add `auth`-only middleware, or re-define the gate to restrict. **`is_admin` optional.**
- **Strictness**: `Gate::define('view-bkash-admin', fn ($user) => $user->hasRole('admin'));` in your provider (yours wins), or a `canAccessBkashAdmin()` method, or drop `can:view-bkash-admin`.

## 4. Scheduling (`routes/console.php`, run `php artisan schedule:work`)

```php
Schedule::command('bkash:sync-payments --limit=200')->everyTenMinutes(); // timeout recovery
Schedule::command('bkash:reconcile --days=1')->dailyAt('03:00');         // mismatch audit
// optional bkash_logs retention purge (note PII retention policy)
```

## 5. Audit + verify

```bash
php artisan bkash:production-check   # read-only hardening audit + snippets
php artisan bkash:health --live      # credentials + REAL token (≤2 grant/hour!)
php artisan bkash:reconcile          # stored vs live bKash state
php artisan cache:clear
php artisan schedule:list
```

- **`bkash:production-check`** (advisory, always exit 0) flags: non-production env, `APP_DEBUG`, non-HTTPS `APP_URL`, empty `APP_KEY`, `SESSION_SECURE_COOKIE`, `BKASH_SANDBOX`, missing `BKASH_APP_KEY/SECRET/USERNAME/PASSWORD`, non-HTTPS callback, `cache.default=file/array`, `queue.default=sync`, admin missing `auth`, `bkash_logs`, missing tables.
- **Security reminders**: webhook verified (SNS signature + cert pinning + replay), callback confirmed via Execute/Query, refunds sku+reason + approval gate, secrets redacted in logs/`bkash_logs`, `raw` may contain PII — retention policy, `bkash_logs` bounded.

## 6. Switch checklist

- [ ] sandbox tested end-to-end → production credentials + `BKASH_SANDBOX=false`
- [ ] HTTPS `APP_URL` + `BKASH_CALLBACK_URL` + `SESSION_SECURE_COOKIE`
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, secrets in `.env`, `.gitignore`
- [ ] durable cache + queue + scheduler + worker
- [ ] `migrate --force`, `bkash:production-check`, `bkash:health --live`
- [ ] `bkash:reconcile` scheduled; `bkash_logs` retention
- [ ] admin `auth` + gate; no `is_admin` needed
