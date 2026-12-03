---
title: API roadmap
weight: 2
---

> Canonical doc for bKash API coverage, contract notes, and release roadmap.

## Official API Baseline

Target: **bKash Tokenized Checkout v2**.

- Product overview: https://developer.bka.sh/docs/product-overview
- llms index: https://developer.bka.sh/llms.txt
- Grant token: https://developer.bka.sh/docs/grant-token.md
- Refresh token: https://developer.bka.sh/docs/refresh-token.md
- Create payment: https://developer.bka.sh/docs/create-payment-3.md
- Execute payment: https://developer.bka.sh/docs/execute-payment-4.md
- Query payment: https://developer.bka.sh/docs/query-payment.md
- Search transaction: https://developer.bka.sh/docs/search-transaction.md
- Refund: https://developer.bka.sh/docs/refund.md
- Refund status: https://developer.bka.sh/docs/refund-status.md
- Create/Execute/Query/Cancel agreement: see llms index
- Payment/Refund error codes: https://developer.bka.sh/docs/payment-error-codes.md, https://developer.bka.sh/docs/refund-error-codes.md

## Base URLs

- Sandbox: `https://tokenized.sandbox.bka.sh/v2/tokenized-checkout`
- Production: `https://tokenized.pay.bka.sh/v2/tokenized-checkout`

## Coverage Matrix

| Area | Official Endpoint | Package Method | Phase / Status |
|---|---|---|---|
| Grant Token | `POST /auth/grant-token` | `TokenManager::getToken()` (grant) | MVP (Implemented) |
| Refresh Token | `POST /auth/refresh-token` | `TokenManager::getToken()` (refresh) | MVP (Implemented) |
| Create Payment | `POST /payment/create` | `PaymentService::create()` | MVP (Implemented) |
| Execute Payment | `POST /payment/execute` | `PaymentService::execute()` / `executeSafely()` | MVP (Implemented) |
| Query Payment | `POST /query/payment` | `PaymentService::query()` | MVP (Implemented) |
| Search Transaction | `POST /general/search-transaction` | `PaymentService::search()` | MVP (Implemented) |
| Refund | `POST /refund/payment/transaction` | `RefundService::refund()` | MVP (Implemented) |
| Refund Status | `POST /refund/payment/status` | `RefundService::status()` | MVP (Implemented) |
| Create Agreement | `POST /agreement/create` | `AgreementService::create()` | Phase 2 (Implemented) |
| Execute Agreement | `POST /agreement/execute` (`agreementId`, NOT paymentID!) | `AgreementService::execute()` | Phase 2 (Implemented) |
| Query Agreement | `POST /agreement/status` | `AgreementService::status()` | Phase 2 (Implemented) |
| Cancel Agreement | `POST /agreement/cancel` | `AgreementService::cancel()` | Phase 2 (Implemented) |
| Payment with Agreement | `POST /payment-with-agreement/create` | `AgreementService::charge()` | Phase 2 (Implemented) |
| Execute Payment with Agreement | `POST /payment-with-agreement/execute` | `AgreementService::executeCharge()` / `executeChargeSafely()` | Phase 2 (Implemented) |
| Auth & Capture | `POST /payment/capture`, `POST /payment/void` | `PaymentService::capture()` / `void()` | Phase 2/3 (Implemented) |
| Webhook/IPN | Merchant webhook receiver (SNS) | `BkashWebhookController` + `WebhookReceived`/`WebhookFailed` | Phase 3 (Implemented) |
| Payout/Disbursement | Product-specific payout APIs | — | Not in scope (needs bKash approval) |

## Contract Notes

- **Auth headers**: grant/refresh use `username`, `password`; other APIs use `Authorization: <id_token>` and `X-App-Key`.
- **Execute safety**: execute once per `paymentId`; on timeout, query before retry.
- **Refund rules**: `sku` and `reason` required; max 10 partial refunds, within 60 days, no duplicate within 10 minutes, amount <= `maxRefundableAmount`.
- **Token rules**: refresh around 50-55 min; max 2 grant/refresh calls/hour.
- **Error handling**: map bKash error code/message to typed exceptions; show user-friendly message.

## Legacy Compatibility

Many existing packages use v1.2.0-beta and fields like `paymentID`/`trxID`. This is **implemented** via the version profile system:

- `src/Client/VersionProfile.php` - contract
- `src/Client/AbstractVersionProfile.php` - base with endpoint overrides + key translation
- `src/Client/Versions/V2.php` and `V1_2Beta.php` - built-in profiles
- `src/Client/VersionRegistry.php` - resolution + custom profile registration
- Config keys: `api_version`, `versions`, `endpoint_overrides` (global or per-account)

## Release Roadmap

### v0.1 - Foundation (MVP) — Implemented
- [x] Package skeleton, config, service provider, facade (`nafiur/laravel-bkash`, `Nafiur\Bkash\`).
- [x] Token grant/refresh with cache lock and rate-limit guard (`TokenManager`).
- [x] Payment create/execute/query/search (`PaymentService`).
- [x] Refund/refund status (`sku`, `reason` required, 10-min duplicate guard in `RefundService`).
- [x] Callback controller + events, basic idempotency (`BkashCallbackController`).
- [x] Pest tests with `Http::fake()`.

### v0.2 - Production Hardening — Implemented (v0.1.0)
- [x] Execute timeout recovery and safe retry rules (`PaymentService::executeSafely()`).
- [x] Optional payment/refund persistence and audit events.
- [x] Webhook receiver, signature verification, replay protection.
- [x] Structured exceptions (`BkashException` hierarchy); redacted request logging and correlation IDs (`BKASH_LOGGING_ENABLED`).
- [x] `bkash:health`, `bkash:install`, `bkash:sync-payments`.

### v0.3 - Agreement & Advanced Checkout — Implemented (v0.1.0)
- [x] Agreement CRUD/query/cancel (`AgreementService::create/execute/status/cancel`).
- [x] Payment with agreement (`AgreementService::charge/executeCharge/executeChargeSafely`).
- [x] Auth & Capture (`PaymentService::capture/void`).
- [x] Multi-account config switching (`Bkash::account()`) and runtime/tenant credential resolver (`Bkash::withCredentials()`, isolated token cache per credential set).

### v0.4 - Operations & Integrations — Implemented (v0.2.0)
- [x] Reconciliation report with CSV export (`bkash:reconcile --export`).
- [x] Refund eligibility checker (`RefundService::eligibility()`) and approval workflow gate (`refundIfEligible()`).
- [x] Payment link/invoice page with expiry (`PaymentLinkService` + hosted pay page).
- [x] Alerts (`WebhookFailed`), webhook simulator (`bkash:webhook-simulate`), `Bkash::fake()` rich scenarios.
- [x] Postman collection (in package repo, `postman/`); publishable stubs, notification templates remain app-side.

### v1.0 - Stable Release — Largely done (v0.2.0)
- [x] Full CI matrix (GitHub Actions: PHP 8.2–8.4 × Laravel 10–12), Pint style gate.
- [x] Upgrade guide (`UPGRADING.md`).
- [ ] Docs/examples site polish, semantic versioning discipline ongoing, Packagist release (manual submit step).

### v1.x - Optional Admin UI & Ecosystem — Minimal version implemented (v0.2.0)
- [x] **Premium publishable admin theme** (opt-in `BKASH_ADMIN_ENABLED`, Blade `@yield`+partials): dashboard KPIs + 6-month chart, payments + refunds search, refund form (approval gate), **agreements + cancel**, **recurring charge**, **dynamic charging**, **webhooks**, **request logs**, health + live-token check.
- [x] RBAC via configurable middleware; no secrets exposed in views.
- [ ] Filament/Nova/Backpack integrations (community/optional).