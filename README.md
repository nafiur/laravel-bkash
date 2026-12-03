<p align="center">
  <img src="./art/banner.png" alt="laravel-bkash banner" width="100%">
</p>

# Laravel bKash

A modern, secure, and developer-friendly Laravel package for **bKash Tokenized Checkout (v2 & legacy v1.2.0-beta)**.

---

## Documentation

The full guide lives in [`docs/`](./docs) in this repository. Start here:

- [Introduction](./docs/introduction.md)
- [Installation](./docs/installation.md)
- [Quick start](./docs/quick-start.md)
- [Payments](./docs/guide/payments.md)
- [Production](./docs/operations/production.md)
- [Security](./docs/operations/security.md)

The same content is rendered by a Spatie-style Laravel docs app in
[`nafiur/laravel-bkash-docs`](https://github.com/nafiur/laravel-bkash-docs),
published at **<https://nafiur.com/documentation/laravel-bkash>**.

---

## Features

* **Tokenized Checkout v2 First** — Built for the latest official bKash v2 API with optional `v1.2.0-beta` (`v1`) compatibility and dynamic endpoint overrides.
* **Smart Token Management** — Automatic `id_token` & `refresh_token` caching with `Cache::lock()` protection and transparent `401` retry.
* **Complete Payment & Refund Flow** — Create, execute, query, search by `trxId`, issue full/partial refunds, and check refund status.
* **Agreement Flow (Recurring Payments)** — Create/execute/cancel agreements and charge saved agreements with a single PIN, on both v2 and the legacy shared-endpoint format.
* **Auth & Capture** — Create payments with `intent: authorization`, then `capture()` or `void()` them.
* **Verified Webhooks** — SNS-signature-verified webhook receiver with subscription confirmation and replay protection.
* **Optional Persistence** — Publishable migration + model to store payments, with a `bkash:sync-payments` recovery command.
* **Payment Links** — Signed, expiring invoice URLs with a hosted pay page.
* **Reconciliation & Admin** — `bkash:reconcile` mismatch report (+CSV export) and an opt-in minimal admin dashboard.
* **Multi-tenant Ready** — `Bkash::withCredentials()` per-tenant credentials with isolated token caches.
* **Auditable** — opt-in request logging with secrets redacted and correlation IDs carried into exceptions.
* **Testing-first** — `Bkash::fake()` runs real services (validation, guards, events) against canned responses.
* **Typed DTOs & Domain Exceptions** — Clean `PaymentResponse` and `RefundResponse` objects plus granular exceptions (`BkashAuthException`, `BkashPaymentException`, `BkashRefundException`).
* **Multi-Account & Multi-Tenant Ready** — Switch accounts via `Bkash::account('secondary')` or pass runtime credentials.
* **Secure by Default** — `executeSafely()` follows official bKash guidance (Query fallback on timeout/already-completed), local duplicate-refund guard (10-minute window), and a token rate-limit guard (max 2 grant calls/hour).
* **Laravel Auto-Discovery** — Built on Laravel's `Http` client for seamless `Http::fake()` testing, config publishing, and built-in callback routing + events.

---

## Requirements

* **PHP:** `^8.2`
* **Laravel:** `^10.0` | `^11.0` | `^12.0` | `^13.0`

---

## Installation

Install the package via Composer:

```bash
composer require nafiur/laravel-bkash
```

Publish the configuration file (`config/bkash.php`):

```bash
php artisan vendor:publish --tag=bkash-config
```

Or run the interactive installer, which publishes the config and prints a setup checklist:

```bash
php artisan bkash:install
```

---

## Configuration

Add your bKash merchant credentials to your `.env` file:

```env
BKASH_SANDBOX=true
BKASH_API_VERSION=v2

BKASH_APP_KEY=your_app_key
BKASH_APP_SECRET=your_app_secret
BKASH_USERNAME=your_username
BKASH_PASSWORD=your_password
BKASH_CALLBACK_URL=https://your-app.com/bkash/callback
```

> **Note:** Set `BKASH_SANDBOX=false` in production.

### Sandbox Test Credentials

For quick sandbox testing, you can use bKash's public demo merchant credentials in your `.env`:

```env
BKASH_SANDBOX=true
BKASH_APP_KEY='0vWQuCRGiUX7EPVjQDr0EUAYtc'
BKASH_APP_SECRET='jcUNPBgbcqEDedNKdvE4G1cAK7D3hCjmJccNPZZBq96QIxxwAMEx'
BKASH_USERNAME='01770618567'
BKASH_PASSWORD='D7DaC<*E*eG'
BKASH_SANDBOX_URL=https://tokenized.sandbox.bka.sh
BKASH_PRODUCTION_URL=https://tokenized.pay.bka.sh
```

Use these bKash sandbox wallet numbers when testing payments and agreements in sandbox mode:

| Field | Value |
| :--- | :--- |
| **Testing Numbers** | `01929918378`, `01619777283`, `01619777282`, `01823074817` |
| **OTP** | `123456` |
| **PIN** | `12121` |

---

## Console Commands

```bash
php artisan bkash:install
```
Publishes `config/bkash.php` (use `--force` to overwrite) and prints the `.env` checklist and next steps.

```bash
php artisan bkash:health [--live] [--account=secondary]
```
Validates that all credentials are set, and shows the resolved mode (`sandbox`/`production`), API version, and base URL. Exits non-zero when something is missing.

With `--live` it also requests a real token from bKash to verify connectivity end-to-end. Use it sparingly — bKash allows at most **2 grant/refresh calls per hour**, and the package's built-in rate-limit guard enforces this.

```bash
php artisan bkash:sync-payments [--limit=100] [--account=secondary]
```
Re-queries unresolved (`Initiated`/`Authorized`) payments stored by the persistence feature and updates their status. See [Optional Persistence](#optional-persistence).

```bash
php artisan bkash:production-check
```
**Production-hardening audit** (read-only, advisory). Checks environment (`APP_ENV`, `APP_DEBUG`, HTTPS `APP_URL`, `APP_KEY`, `SESSION_SECURE_COOKIE`), bKash (`BKASH_SANDBOX=false`, `BKASH_APP_KEY`/`BKASH_APP_SECRET`/`BKASH_USERNAME`/`BKASH_PASSWORD`, HTTPS callback), durable cache + async queue, admin `auth` + `can:view-bkash-admin`, `bkash_logs`, and tables — prints PASS/WARN + ready-to-paste scheduling snippets. Always exits 0. Combine with `php artisan bkash:health --live` (≤2 token calls/hour).

```bash
php artisan vendor:publish --tag=bkash-env
```
Ships **`.env.production.example`** (production env template: https, `BKASH_SANDBOX=false`, `BKASH_LOG_DATABASE`, `SESSION_SECURE_COOKIE`, redis cache/queue, admin auth, production URLs...).

**Recommended scheduling** (`routes/console.php`, run `php artisan schedule:work`):
```php
Schedule::command('bkash:sync-payments --limit=200')->everyTenMinutes();
Schedule::command('bkash:reconcile --days=1')->dailyAt('03:00');
// optional bkash_logs retention purge
```

---

## Quick Start

### 1. Create a Payment

```php
use Nafiur\Bkash\Facades\Bkash;

$payment = Bkash::payment()->create([
    'amount' => 100,
    'invoice' => 'INV-1001',
    'payer_reference' => '017XXXXXXXX',
    'callback_url' => route('bkash.callback'), // optional if BKASH_CALLBACK_URL is set
]);

return redirect()->away($payment->bkashUrl());
```

### 2. Handle the Callback

The package registers a default `GET /bkash/callback` route (`bkash.callback`) that validates the callback, safely executes the payment, and dispatches `Nafiur\Bkash\Events\PaymentExecuted`.

To handle it in your own controller instead, set `BKASH_ROUTES_ENABLED=false` in `.env` and call `executeSafely()` manually:

```php
use Illuminate\Http\Request;
use Nafiur\Bkash\Facades\Bkash;

public function callback(Request $request)
{
    $paymentId = $request->query('paymentID') ?? $request->query('paymentId');
    $status = strtolower((string) $request->query('status'));

    if ($status !== 'success' || ! $paymentId) {
        return redirect()->route('checkout.failed');
    }

    $payment = Bkash::payment()->executeSafely($paymentId);

    if ($payment->isCompleted()) {
        $trxId = $payment->trxId();
        $amount = $payment->amount();
        // Fulfill order...
    }

    return redirect()->route('checkout.success');
}
```

> **Why `executeSafely()`?** Per official bKash guidance, if Execute times out or reports "already completed" (e.g. a user refreshed the callback page), you should Query the payment and use its actual state instead of failing. `executeSafely()` does exactly that; any other error is rethrown as `BkashPaymentException`.

### 3. Listening to Built-in Events

The package dispatches `Nafiur\Bkash\Events\PaymentCreated` (payment session created) and `Nafiur\Bkash\Events\PaymentExecuted` (payment finalized). If you use the built-in callback route, listen for `PaymentExecuted` in your `AppServiceProvider`:

```php
use Illuminate\Support\Facades\Event;
use Nafiur\Bkash\Events\PaymentExecuted;

Event::listen(PaymentExecuted::class, function (PaymentExecuted $event) {
    $payment = $event->payment;

    if ($payment->isCompleted()) {
        // $payment->paymentId(), $payment->trxId(), $payment->merchantInvoiceNumber()
    }
});
```

---

## Query, Search & Refunds

### Query Payment Status

```php
$payment = Bkash::payment()->query($paymentId);

if ($payment->isCompleted()) {
    // Verified
}
```

### Search Transaction by `trxId`

```php
$transaction = Bkash::payment()->search($trxId);
```

### Refund a Transaction

```php
$refund = Bkash::refund()->refund([
    'payment_id' => $paymentId,
    'trx_id' => $trxId,
    'refund_amount' => 50,
    'sku' => 'SKU-123',
    'reason' => 'Customer requested partial refund',
]);

if ($refund->isCompleted()) {
    $refundTrxId = $refund->refundTrxId();
}
```

`sku` and `reason` are required by the bKash v2 contract. Identical refunds are blocked locally for 10 minutes (bKash itself rejects duplicates in that window) — a `BkashRefundException` with error code `DUPLICATE_REFUND` is thrown before the request is sent.

### Check Refund Status

```php
$status = Bkash::refund()->status($paymentId, $trxId);
```

---

## Agreements (Recurring Payments)

Charge returning customers with a single PIN using the Tokenized Checkout agreement flow.

### Create & Execute an Agreement

```php
// 1. Start the agreement; redirect the customer to $agreement->bkashUrl().
$agreement = Bkash::agreement()->create('01700000000'); // payer reference (e.g. customer MSISDN)

// 2. After the success callback, finalize it and store the agreementId.
//    NOTE: callback sends `agreementId`, NOT paymentID; POST /agreement/execute takes `agreementId`!
$agreement = Bkash::agreement()->execute($agreementId);
$agreementId = $agreement->agreementId(); // save this with the customer
```

The customer confirms with wallet number + OTP on bKash's page. Events: `AgreementCreated`, `AgreementExecuted`.

### Manage Agreements

```php
Bkash::agreement()->status($agreementId);  // query current status
Bkash::agreement()->cancel($agreementId);  // stop future charges
```

### Charge Against a Saved Agreement

```php
// Customer only enters their PIN.
$payment = Bkash::agreement()->charge([
    'agreement_id' => $agreementId,
    'amount' => 250,
    'invoice' => 'INV-9',
]);

// After the success callback, finalize with the same safe recovery as payments:
$payment = Bkash::agreement()->executeChargeSafely($paymentId);
```

> **Note:** The built-in `GET /bkash/callback` route finalizes *payments*. Agreement flows (and their callbacks) should be handled in your own controller — set `BKASH_ROUTES_ENABLED=false` or point the agreement `callbackURL` at your own route and call `execute()` / `executeChargeSafely()` there.

---

## Auth & Capture (Reservations)

For booking flows where you authorize funds first and capture later:

```php
// 1. Authorize: create with the authorization intent, then execute as usual.
Bkash::payment()->create(['amount' => 500, 'invoice' => 'BOOK-1', 'intent' => 'authorization']);
// ... redirect to bkashURL, then executeSafely($paymentId) after the callback.
// The payment is now 'Authorized'.

// 2a. Service delivered? Capture the funds.
Bkash::payment()->capture($paymentId);

// 2b. Booking cancelled? Release the funds.
Bkash::payment()->void($paymentId);
```

If Execute times out, Query the payment: `Authorized` means the flow succeeded (per official guidance) — don't retry create in that case.

---

## Webhooks (IPN)

Receive transaction notifications from bKash (AWS SNS format) with full verification:

```env
BKASH_WEBHOOKS_ENABLED=true
```

This registers `POST /bkash/webhook` (outside the `web` middleware group, so no CSRF issues). Every notification is:

- **Signature-verified** against the SNS signing certificate (only trusted `*.amazonaws.com` HTTPS cert URLs) — invalid signatures get `401`
- **Replay-protected** — each `MessageId` is processed exactly once
- **Subscription-confirmed** — `SubscriptionConfirmation` messages automatically visit the SNS `SubscribeURL`

Handle notifications via the `WebhookReceived` event:

```php
use Illuminate\Support\Facades\Event;
use Nafiur\Bkash\Events\WebhookReceived;

Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
    $message = $event->message; // decoded transaction payload from bKash
    // $message['trxId'], $message['transactionStatus'], ...
});
```

> **Note:** Webhook notifications are advisory. For money-critical decisions, confirm with `Bkash::payment()->query($paymentId)` — the same principle the callback uses.

---

## Optional Persistence

Store payment/refund/agreement/webhook state locally (useful for recovery, reconciliation and audit):

```bash
php artisan vendor:publish --tag=bkash-migrations
php artisan migrate
```

Enable recording in `.env`:

```env
BKASH_PERSIST_PAYMENTS=true
```

With the feature enabled:

- The built-in callback route upserts each executed payment into `bkash_payments`
- Successful refunds are upserted into `bkash_refunds` (`RefundService`)
- Executed agreements are upserted into `bkash_agreements` (`AgreementService::execute()`)
- Verified webhooks are stored in `bkash_webhooks` (rejected ones never reach the table)
- Your own code can record any response: `BkashPayment::record()`, `BkashRefund::record()`, `BkashAgreement::record()`, `BkashWebhook::record()`

### Recover Unresolved Payments

Payments left in `Initiated`/`Authorized` state (e.g. the user never returned from bKash) can be re-checked against the Query Payment API:

```bash
php artisan bkash:sync-payments [--limit=100] [--account=default]
```

Schedule it for reliable recovery:

```php
// routes/console.php
Schedule::command('bkash:sync-payments --limit=200')->everyTenMinutes();
```

### Migrating From Another bKash Package

Moving from `theihasan/laravel-bkash`, `polashmahmud/bkash`, `karim007/laravel-bkash-tokenize` or `mahedi250/bkash`? After installing this package, back up your DB and run a single command:

```bash
php artisan bkash:migrate-data --from=theihasan      # bkash_payments + bkash_refunds
# php artisan bkash:migrate-data --from=polashmahmud # bkashes
```

It renames colliding source tables, creates our schema, copies data with key mapping, verifies counts, and **never drops your source tables**. karim007/mahedi250 have no own tables — nothing to migrate. See the [Migration Guide](./MIGRATING.md).

---

## Dynamic Charging

bKash has **no separate Dynamic Charging endpoint** — fees ride on `payment/create`. This service computes a **service fee** (`fixed` / `percentage` / `slab` + min/max caps + customer share), applies the total, and forwards `subMerchantName` + `merchantAssociationInfo` for aggregators:

```php
use Nafiur\Bkash\DynamicCharging\{FeeRule, FeeModel, FeeSlab};

[$payment, $breakdown] = Bkash::dynamicCharging()->create(
    ['amount' => 100, 'invoice' => 'INV-1',
     'sub_merchant_name' => 'ShopX',                       // aggregators
     'merchantAssociationInfo' => ['MI' => 'MID54', 'RF' => '123456789']], // TLV or raw string
    new FeeRule(model: FeeModel::Percentage, percentage: 5, customerShare: 0.5),
);
// $breakdown->totalCharged, ->customerFee, ->merchantFee, ->merchantReceives ...

// Or just compute (nothing sent):
$breakdown = Bkash::dynamicCharging()->quote(100, new FeeRule(model: FeeModel::Fixed, fee: 10));
```

**`merchantAssociationInfo`** TLV (2-letter tag + 2-digit length + value; tags **MI/MW/RF**): `MI05MID54RF09123456789`. Encode an array with `MerchantAssociationInfo::encode([...])`.

> Note: which party actually pays/settles the fee on bKash's side depends on your **merchant agreement with bKash**. `FeeBreakdown` computes what to charge + what you receive so you can apply your model.

## Recurring Payment

Saved **Agreement** + payment-with-agreement on a schedule, without re-collecting wallet + OTP. Schedule it yourself with Laravel:

```php
Bkash::recurring()->chargeScheduled([
    'agreement_id' => $sub->agreement_id,
    'amount' => $sub->amount,
    'invoice' => 'SUB-'.$sub->id.'-'.now()->format('Ymd'), // unique per occurrence!
]);
// = payment-with-agreement create + executeChargeSafely (query fallback)
```

```php
// routes/console.php — run `php artisan schedule:work`
Schedule::call(fn () => /* chargeScheduled(...) for each due subscriber */ null)->monthly();
```

`Bkash::recurring()->charge()` / `execute()` also available. **Note:** full "no approval at all" recurring depends on your bKash **Recurring Payment** product setup; API-wise this issues + executes a payment-with-agreement safely. Agreements can be cancelled (`Bkash::agreement()->cancel()`).

---

## Reconciliation

`bkash:reconcile` compares stored payments with the live Query Payment API and reports mismatches (status/trxId/amount), optionally as CSV:

```bash
php artisan bkash:reconcile [--days=7] [--limit=500] [--export=report.csv] [--account=default]
```

Exits non-zero when mismatches are found — ideal for a scheduled audit job.

## Refund Eligibility

Check bKash's refund rules locally before sending a request (Completed state, amount within limits, ≤10 partial refunds, within 60 days):

```php
[$payment, $refundStatus] = [Bkash::payment()->query($id), Bkash::refund()->status($id, $trxId)];

$result = Bkash::refund()->eligibility($payment, 50, $refundStatus);
// ['eligible' => bool, 'reasons' => string[]]
```

For staff-facing refund flows, use the approval gate — it checks the rules against the live APIs and **never sends an ineligible refund to bKash**:

```php
// Queries the payment + refund history first; throws BkashRefundException
// (code NOT_ELIGIBLE) with the exact reasons when any rule fails.
[$refund, $report] = Bkash::refund()->refundIfEligible([
    'payment_id' => $paymentId, 'trx_id' => $trxId,
    'refund_amount' => 50, 'sku' => 'SKU-1', 'reason' => 'damaged item',
]);
```

---

## Multi-Tenant Credentials

When each tenant has its own bKash merchant account, pass credentials at runtime instead of config. Each credential set gets an isolated token cache, so tenants never share tokens:

```php
Bkash::withCredentials([
    'app_key' => $tenant->bkash_app_key,
    'app_secret' => $tenant->bkash_app_secret,
    'username' => $tenant->bkash_username,
    'password' => $tenant->bkash_password,
])->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);
```

The original manager is untouched (immutable clones), so the facade stays safe to call from configured accounts elsewhere.

---

## Request Logging (Opt-in)

```env
BKASH_LOGGING_ENABLED=true
BKASH_LOGGING_CHANNEL=stack
```

Every API call is written as a redacted debug line — `app_secret`, `password`, tokens never appear — with a `correlation_id` that is also carried by thrown exceptions (`$e->context()['correlation_id']`), so a support ticket maps straight back to the failing request in your logs.

**This writes to a log file, not a table.**

### Database audit table (opt-in, `BKASH_LOG_DATABASE`)

For a **queryable audit trail**, also enable table logging. It works independently of `BKASH_LOGGING_ENABLED`; publish + migrate, and every API call is persisted with secrets redacted to **`bkash_logs`**:

```env
BKASH_LOG_DATABASE=true
```

```bash
php artisan vendor:publish --tag=bkash-migrations
php artisan migrate
```

```php
use Nafiur\Bkash\Models\BkashRequestLog;

BkashRequestLog::where('failed', true)->latest()->take(50)->get();
BkashRequestLog::where('endpoint', 'payment.create')->where('account', 'default')->get();
// ->endpoint, ->correlation_id, ->http_status, ->duration_ms,
// ->request (redacted), ->response (redacted), ->error, ->failed
```

- `app_secret`, `password`, tokens are **never** stored
- a logging failure (e.g. missing table) **never breaks payment handling**

---

## Feature Toggles

Payments, refunds, agreements, recurring payments, dynamic charging and payment links are **on by default**. Disable any individually (e.g. for staged rollouts or a read-only mode):

```env
BKASH_PAYMENTS_ENABLED=true
BKASH_REFUNDS_ENABLED=true
BKASH_AGREEMENTS_ENABLED=true
BKASH_RECURRING_ENABLED=true
BKASH_DYNAMIC_CHARGING_ENABLED=true
BKASH_PAYMENT_LINKS_ENABLED=true
```

Setting a flag to `false` makes the matching `Bkash::*()` throw `BkashException` with code `FEATURE_DISABLED`:

```php
try {
    Bkash::recurring()->chargeScheduled([...]);
} catch (\Nafiur\Bkash\Exceptions\BkashException $e) {
    if ($e->errorCode() === 'FEATURE_DISABLED') { /* feature off */ }
}
```

Notes:

- **`refunds`** = `Bkash::refund()`, **`dynamic_charging`** still needs `payments` enabled, **`recurring`** needs `agreements` enabled
- **Payment Links** separately: `BKASH_PAYMENT_LINKS_ENABLED` controls the package **routes + pay page** (404 when off); `Bkash::paymentLink()` service factory always available
- route-level flags also exist: `BKASH_ROUTES_ENABLED`, `BKASH_ADMIN_ENABLED`, `BKASH_WEBHOOKS_ENABLED`, `BKASH_PERSIST_PAYMENTS`
- a package flag doesn't grant **bKash-server-side** product access — Dynamic Charging / Recurring / Agreements / Refunds must be enabled on your bKash merchant too

## Limits & bKash-side Requirements

This package ships the API integration and the app-side safeguards. Some behaviour is owned by bKash and **cannot be changed from code**. They are listed here so you can plan for them before going live.

| Area | What this package does | What bKash controls |
| --- | --- | --- |
| **Dynamic Charging settlement** | Computes the fee (`FeeBreakdown`), adds it to the total, sends `subMerchantName` + `merchantAssociationInfo` (TLV `MI`/`MW`/`RF`) on `payment/create` | Who actually bears/settles the service fee (customer vs merchant) is defined in your **merchant agreement** |
| **Recurring without re-approval** | Saves an agreement, charges via `payment-with-agreement/create` + `executeChargeSafely()` | True "no approval" debits require the **Recurring Payment** product on your merchant account |
| **Agreements / Refunds / Dynamic Charging** | Feature flag, API service, admin UI | The product must be enabled **server-side** for your merchant; a package flag cannot grant it |
| **Callback / return URL trust** | Never trusts callback `status`/query params; confirms with Execute or Query (state + amount + invoice) | The callback signature is a hint, not proof; server-to-server confirmation is the source of truth |
| **Payout / disbursement** | Not implemented (out of scope) | Separate product approval + a dedicated payout API |
| **Fees, settlement timing, limits** | Surfaces whatever the API returns | Fee rate, T+ schedule, settlement account and transaction limits come from your contract |
| **Sandbox vs production** | Same code path, different base URL/keys | Sandbox may behave differently or not offer every product; sandbox keys never work in production |

A few practical consequences:

- **Flags are not permissions.** `BKASH_RECURRING_ENABLED=true` only opens the package path. If bKash has not enabled Recurring for your merchant, the call still fails on bKash's side.
- **Recurring scheduling lives in your app.** The package executes a charge safely; it does not run a scheduler. Use Laravel's scheduler (`Schedule::call(...)->daily()` etc.) with your own idempotency key.
- **Dynamic Charging has no separate endpoint.** It rides `payment/create`; the fee engine is a calculation helper, not a bKash settlement instruction.
- **Two logging switches, two jobs.** `BKASH_LOGGING_ENABLED` writes request/response debug to your log channel; `BKASH_LOG_DATABASE` writes redacted audit rows to `bkash_logs`.
- **`raw` may contain PII.** Redaction covers secrets, not customer data — set your own retention/purge policy for `bkash_payments.raw`, `bkash_webhooks.payload` and `bkash_logs`.
- **A callback `signature` is not authentication by itself.** Always resolve the final state through Execute/Query (the package does this in `executeSafely()` and the callback/webhook handlers).

### Before go-live: confirm with your bKash relationship manager

- [ ] Merchant account is live (not sandbox) and `BKASH_CALLBACK_URL` is reachable over HTTPS.
- [ ] Each product you plan to use is enabled: Payments, Refunds, Agreements, Recurring, Dynamic Charging.
- [ ] Refund rules (window, partial refunds, `sku`/`reason` requirements) match your support flow.
- [ ] Fee model and who bears the service fee are agreed in writing.
- [ ] Settlement account, T+ schedule and transaction limits are known.
- [ ] Production credentials are in `.env` with `BKASH_SANDBOX=false` and `APP_ENV=production`.

## Payment Links

Share a signed, expiring "invoice link" with a customer — they open a hosted pay page and confirm:

```env
BKASH_PAYMENT_LINKS_ENABLED=true
```

```php
$url = Bkash::paymentLink()->create([
    'amount' => 500,
    'invoice' => 'INV-100',
    'name' => 'Optional Customer Name',
    'expires_at' => now()->addDays(3), // default: 7 days
]);

// Send $url by SMS/email. Invalid/expired links return 410 automatically.
```

The views are publishable for customization:

```bash
php artisan vendor:publish --tag=bkash-views
```

---

## Ready-made Stubs

Get a head start on listeners and notifications — publishes a verified-webhook listener and a "payment successful" mail notification into your app:

```bash
php artisan vendor:publish --tag=bkash-stubs
```

This creates `app/Listeners/PaymentWebhookListener.php` (wire it to `WebhookReceived` in `Event::discover()`) and `app/Notifications/BkashPaymentSuccessful.php` — both fully commented and ready to adapt.

---

## Admin Panel (Opt-in)

A **premium, publishable** admin theme at `/bkash/admin` (Blade layout `bkash::layouts.admin` with `@yield` + partials, publishable via `--tag=bkash-views`):

```env
BKASH_ADMIN_ENABLED=true
```

**Pages:**
- `/bkash/admin` — **Dashboard**: KPI cards (total / completed / unresolved / completed volume / refunded / net), **6-month inflow vs outflow chart**, cash-flow summary, latest payments
- `/bkash/admin/payments` — **searchable + status-filtered** payments table
- `/bkash/admin/refunds` — refund history + **new-refund form** (goes through the `refundIfEligible()` approval gate; `sku` + `reason` required)
- `/bkash/admin/agreements` — saved agreements + cancel
- `/bkash/admin/recurring` — saved agreements + charge-now + scheduling hint
- `/bkash/admin/dynamic-charging` — service-fee payment form
- `/bkash/admin/webhooks` — verified webhook log
- `/bkash/admin/logs` — redacted `bkash_logs` audit
- `/bkash/admin/health` — account/credential checklist, mode, API version, base URL, feature flags, **live token check** button

Access control stays in your hands — configure the route middleware:

```php
'admin' => ['middleware' => ['web', 'auth', 'can:view-bkash-admin']],
```

**`view-bkash-admin` gate is auto-registered** (no need to define it yourself; apps boot after packages, so your own `Gate::define('view-bkash-admin', ...)` still wins). Default logic, in order:

1. `$user->canAccessBkashAdmin()` method, if your User model has one
2. `$user->is_admin` attribute, **if it exists** (respects `true`/`false`)
3. **No `is_admin` column/feature in your project? → no error; any authenticated user passes** (`auth` middleware already requires login). Want strictness? Add your own `Gate::define`, or drop `can:view-bkash-admin`.

**`auth` itself you provide** — scaffold `php artisan make:auth`/Breeze or your own login; without `/login` + a logged-in user, `/bkash/admin` returns `302` to `/login`, not `500`.

Requires persistence to show data (see [Optional Persistence](#optional-persistence)); each page degrades gracefully when tables are missing.

---

## Webhook Simulator

Develop and test your `WebhookReceived` listeners locally without a real webhook:

```bash
php artisan bkash:webhook-simulate --paymentId=TR001 --trxId=TRX9 --status=Completed --amount=100
```

Rejected/tampered notifications dispatch `WebhookFailed` — listen to it for alerting:

```php
use Nafiur\Bkash\Events\WebhookFailed;

Event::listen(WebhookFailed::class, fn ($e) => Log::warning('bKash webhook rejected: ' . $e->reason));
```

---

## Testing Your App

`Bkash::fake()` replaces only the HTTP transport — real services keep running, so validation, duplicate-refund guards, safe execution and events are all exercised in your tests:

```php
use Nafiur\Bkash\Facades\Bkash;

public function test_order_is_paid(): void
{
    $fake = Bkash::fake();

    $this->post('/checkout', ['amount' => 100, 'invoice' => 'INV-1']);

    $fake->assertCalled('payment.create');
    $fake->assertExecuted('TRFAKE0001');
}

public function test_insufficient_balance_is_handled(): void
{
    Bkash::fake()->failWith('payment.execute', '2003', 'Insufficient Balance');
    // ... assert your retry/failure handling
}
```

Available on the fake: `withResponse()`, `failWith()`, `assertCalled()`, `assertNotCalled()`, `assertNothingSent()`, `assertExecuted()`.

## Postman Collection

A ready-made Postman collection for all covered endpoints lives in [`postman/bkash-tokenized-checkout-v2.postman_collection.json`](./postman/bkash-tokenized-checkout-v2.postman_collection.json) — set the collection variables and explore the raw API alongside the package.

---

## Error Handling

All API and validation failures throw a domain exception extending `Nafiur\Bkash\Exceptions\BkashException`:

```php
use Nafiur\Bkash\Exceptions\BkashAuthException;
use Nafiur\Bkash\Exceptions\BkashPaymentException;
use Nafiur\Bkash\Exceptions\BkashRefundException;
use Nafiur\Bkash\Facades\Bkash;

try {
    $payment = Bkash::payment()->executeSafely($paymentId);
} catch (BkashPaymentException $e) {
    $code = $e->errorCode();
    $message = $e->getMessage();
    $raw = $e->rawResponse();
} catch (BkashAuthException $e) {
    // Handle credential/token errors
}
```

---

## Multi-Account & Dynamic API Versions

### Multiple Accounts

Define additional accounts in `config/bkash.php` and switch at runtime:

```php
$payment = Bkash::account('secondary')->payment()->create([
    'amount' => 250,
    'invoice' => 'INV-2001',
]);
```

### API Version & Endpoint Overrides

Switch between `v2` (default) and `v1.2.0-beta` (`v1`) globally, per account, or at runtime:

```php
// Runtime override
$payment = Bkash::version('v1')->payment()->create([...]);

// Or configure per account in config/bkash.php
'accounts' => [
    'legacy_store' => [
        'app_key' => env('LEGACY_BKASH_APP_KEY'),
        'app_secret' => env('LEGACY_BKASH_APP_SECRET'),
        'username' => env('LEGACY_BKASH_USERNAME'),
        'password' => env('LEGACY_BKASH_PASSWORD'),
        'api_version' => 'v1.2.0-beta',
        'endpoint_overrides' => [
            'payment.query' => 'query/payment2',
        ],
    ],
],
```

You can also register custom version profiles via `Bkash::extend('v3', MyCustomProfile::class)`.

---

## Testing & Code Quality

```bash
composer test     # Run Pest test suite
composer format   # Format code with Laravel Pint
composer analyse  # Run PHPStan static analysis
```

---

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
