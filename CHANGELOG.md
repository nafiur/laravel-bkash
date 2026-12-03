# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **Per-feature toggles**: `bkash.features.*` env — `BKASH_PAYMENTS_ENABLED`,
  `BKASH_REFUNDS_ENABLED`, `BKASH_AGREEMENTS_ENABLED`,
  `BKASH_RECURRING_ENABLED`, `BKASH_DYNAMIC_CHARGING_ENABLED` (default
  on); disabling throws `BkashException` `FEATURE_DISABLED`. Payment
  Links keep `BKASH_PAYMENT_LINKS_ENABLED`. Feature flag != bKash
  server-side product access.
- **Dynamic Charging**: `Bkash::dynamicCharging()` — service-fee engine
  (`FeeModel` fixed/percentage/slab, `FeeSlab` tiers, min/max caps,
  customer share → `FeeBreakdown`), applies total on `payment/create`,
  forwards `subMerchantName` + `merchantAssociationInfo`, and TLV encoder
  `MerchantAssociationInfo::encode()` (tags MI/MW/RF). No separate
  endpoint; settlement per merchant/bKash agreement.
- **Recurring Payment**: `Bkash::recurring()` (`RecurringPaymentService`)
  — saved-Agreement scheduled charges `charge()`/`chargeScheduled()`
  (+ `executeChargeSafely`), Laravel-scheduler friendly. Full no-approval
  recurring depends on bKash Recurring Payment product setup.
- **`bkash:production-check`**: read-only production-hardening audit +
  ready scheduling snippets (advisory, always exit 0).
- **Auto `view-bkash-admin` gate**: package registers a sensible default
  (`canAccessBkashAdmin()` > `is_admin` > any authenticated); **`is_admin`
  optional**, app re-definition wins; `auth` still required. `bkash-env`
  publish tag ships `.env.production.example`; **`PRODUCTION.md`** guide.
- **Database audit log**: opt-in `bkash.logging.database`
  (`BKASH_LOG_DATABASE`) persists every API call to a publishable
  `bkash_logs` table (endpoint, account, version, correlation id, HTTP
  status, duration ms, redacted request/response, error, failed flag)
  via `BkashRequestLog`; independent of file logging, secrets never
  stored, and logging can never break payment handling.
- **`bkash:migrate-data`**: one-command migration from `theihasan/laravel-bkash` / `polashmahmud/bkash` data tables (collision-safe rename, key mapping, counts, source preserved); guide `MIGRATING.md`.
- **Premium publishable admin theme**: `bkash::layouts.admin` `@yield` + partials; dashboard KPIs + 6-month inflow/outflow, payments search, refunds + approval-gated refund form, health + live token; optional `BKASH_ADMIN_ENABLED`.
- **Configurable callback redirect**: `bkash.routes.callback_redirect`
  (`BKASH_CALLBACK_REDIRECT`, default `/`) and `callback_redirect_failed`
  (`BKASH_CALLBACK_REDIRECT_FAILED`, falls back to `callback_redirect`)
  for post-payment landing; flash data (`bkash_payment` / `bkash_error`)
  is still carried to the target.

- **Laravel 13 support**: `illuminate/*` constraints accept `^13.0`; dev
  toolchain widened (testbench `^11`, Pest `^4`/`^5`, pest-plugin-laravel
  `^4`/`^5`); PHPStan upgraded to `^2.2`. Suite green on Laravel 13 +
  Pest 5; CI matrix extended to PHP 8.2–8.5 × Laravel 10–13.
  **Package runtime still requires PHP `^8.2`; Laravel 13 itself needs PHP `^8.3`.**
- **`Bkash::withCredentials()`**: per-tenant runtime credentials with an
  isolated, namespaced token cache — multi-tenant apps never share tokens
  between tenants or configured accounts.
- **Refund approval gate**: `RefundService::refundIfEligible()` checks the
  live payment + refund history against bKash's rules and throws
  `NOT_ELIGIBLE` with exact reasons before anything reaches the API — the
  safe default for staff-facing refund flows.
- **Redacted request logging**: opt-in (`BKASH_LOGGING_ENABLED`) debug log
  line per API call with secrets redacted and a correlation id carried into
  thrown exceptions for support tracing.
- **Full persistence coverage**: publishable migrations + models for
  `bkash_refunds`, `bkash_agreements` and `bkash_webhooks` alongside
  `bkash_payments`; successful refunds, executed agreements and verified
  webhooks are recorded behind `BKASH_PERSIST_PAYMENTS` (rejected webhooks
  are never stored).
- **Publishable stubs** (`--tag=bkash-stubs`): commented webhook listener
  and payment-successful mail notification for a quick start.
- **Repo docs**: `SECURITY.md` (policy + shipped safety measures) and
  `CONTRIBUTING.md` (dev setup, PR checklist, design ground rules).
- **PHPStan** (level 5) + `phpstan.neon`; config gained `logging.enabled`
  / `logging.channel` (replaces the unused `features.log_requests` /
  `logging.channel` placeholders).

### Documentation

- **`docs/` source + Spatie-style docs app**: the full guide now lives in
  the package repository under `docs/` (Markdown + YAML front matter,
  folder groups, `_index.md`, `weight` ordering) and is rendered by the
  separate `laravel-bkash-docs` Laravel app. The app imports branches into
  atomic versioned releases, supports local and GitHub sources, and ships
  sidebar groups, table of contents, search, code highlighting, version
  switching, `llms.txt` and an hourly scheduled refresh. New
  `php artisan docs:check` validates relative links and
  `php artisan docs:export` builds a static site for Cloudflare Pages
  (client-side search, sitemap, robots and 404).
- **README "Limits & bKash-side Requirements"**: one table of what the
  package does vs what bKash controls (fee settlement, true no-approval
  recurring, server-side product enablement, callback trust, payout,
  settlement/limits, sandbox parity), practical consequences (flags are
  not permissions, scheduler lives in your app, two logging switches,
  `raw` PII retention), and a go-live checklist for your bKash
  relationship manager.

### Fixed

- **Agreement execute contract**: `POST /agreement/execute` takes
  **`agreementId`** (returned by Create Agreement; callback sends
  `agreementId`, NOT `paymentID`!). `AgreementService::execute()` now
  posts `agreementId` (param renamed `$agreementId`); V2 passthrough;
  legacy `v1.2.0-beta` shared `checkout/execute` renames
  `agreementID`→`paymentID`. `executeCharge()` (payment-with-agreement)
  separately still uses `paymentID`. `Bkash::fake()` `agreement.create`
  adds `agreementId`.

## [0.2.0] - 2026-12-02

### Added

- **`Bkash::fake()`**: test double that keeps real services (validation,
  guards, safe execution, events) but replaces the HTTP transport with canned
  responses. Includes `withResponse()`, `failWith()` (error-code scenarios),
  and assertions `assertCalled` / `assertNotCalled` / `assertNothingSent` /
  `assertExecuted`.
- **Refund eligibility checker**: `RefundService::eligibility()` validates
  bKash rules locally (Completed state, refundable amount, max 10 partial
  refunds, 60-day window) before sending a request.
- **`bkash:reconcile`**: compares stored payments with the live Query API
  and reports status/trxId/amount mismatches; `--export` writes a CSV report;
  non-zero exit code on mismatch for scheduled audits.
- **`bkash:webhook-simulate`**: dispatches a sample `WebhookReceived` locally
  for listener development, plus a `WebhookFailed` event dispatched on
  webhook rejections for alerting.
- **Payment Links**: `Bkash::paymentLink()->create()` produces signed,
  expiring invoice URLs backed by a hosted pay page (`BKASH_PAYMENT_LINKS_ENABLED`),
  with publishable views.
- **Admin panel (opt-in)**: minimal dashboard + payments list at
  `/bkash/admin` behind your own middleware/RBAC (`BKASH_ADMIN_ENABLED`).
- **Postman collection** covering every supported endpoint.
- **GitHub Actions CI** (PHP 8.2–8.4 × Laravel 10–12) with Pint style checks,
  and an `UPGRADING.md` guide.

## [0.1.0] - 2026-12-02

First tagged release: secure bKash Tokenized Checkout integration for Laravel.

### Added

- **Dynamic version profile system**: `v2` (default), `v1.2.0-beta` legacy profile,
  custom profiles via `versions` config / `Bkash::extend()`, and `endpoint_overrides`
  (global or per-account) so future bKash versions work without package changes.
  Legacy translation covers the shared create/execute endpoints with automatic
  `mode` injection (`0000` agreement / `0001` with agreement / `0011` checkout URL)
  and `paymentID`/`trxID`/`agreementID` key normalization.
- **Token management**: `TokenManager` grant/refresh with cache lock, expiry buffer,
  grant/refresh rate-limit guard (max 2/hour per bKash rules), and automatic 401 retry.
- **Payments**: `create`, `execute`, `executeSafely` (recovers from execute timeout /
  already-completed errors `2062`/`2068`/`2117`/`2119` by falling back to Query),
  `query`, `search`, plus Auth & Capture `capture()`/`void()`.
- **Refunds**: `refund` (`sku` + `reason` required, with a 10-minute duplicate
  request guard) and `status` (full partial-refund history).
- **Agreements (recurring payments)**: `create`/`execute`/`status`/`cancel`
  agreements, `charge()` against saved agreements and `executeChargeSafely()`.
- **Webhooks**: opt-in `POST /bkash/webhook` receiver with SNS signature
  verification, trusted-certificate host pinning, subscription confirmation,
  and MessageId-based replay protection; verified notifications dispatch
  `WebhookReceived`.
- **Optional persistence**: publishable `bkash_payments` migration, `BkashPayment`
  model with `record()` upsert, callback-route recording when
  `BKASH_PERSIST_PAYMENTS=true`, and `bkash:sync-payments` recovery command.
- **Events**: `PaymentCreated`, `PaymentExecuted`, `AgreementCreated`,
  `AgreementExecuted`, `WebhookReceived`.
- **Callback route** using safe execution, redirecting with flash data.
- **Console commands**: `bkash:install` (publish config + setup checklist),
  `bkash:health` (credential validation, `--live` token check), `bkash:sync-payments`.
- **Typed DTOs** (`PaymentResponse`, `RefundResponse`, `AgreementResponse`) and
  domain exceptions (`BkashAuthException`, `BkashPaymentException`,
  `BkashRefundException`, `BkashAgreementException`, `BkashWebhookException`)
  carrying error code, raw response, and context.
- **Pest test suite** (44 tests): unit + feature with `Http::fake()`, including
  cryptographically verified webhook signature tests.
- `.gitattributes` for consistent line endings and clean dist exports.
