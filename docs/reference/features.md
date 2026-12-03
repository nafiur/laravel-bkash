---
title: Features
weight: 1
---

## 1. Core Payment Features (MVP)

### Token Management
- Grant token and refresh token support.
- Cache token per account/environment.
- Atomic lock during token refresh/grant.
- Auto-refresh before expiry; 401 retry once.
- Respect bKash limit: max 2 grant/refresh calls/hour.

### Tokenized Checkout
- Create payment.
- Execute payment.
- Query payment status.
- Search transaction by `trxId`.
- Support callback URL generation/handling.
- Timeout-safe flow: execute timeout -> query payment -> retry create only if initiated.

### Refund
- Full/partial refund.
- Refund status/history.
- Guardrails: max refundable amount, 60-day window, max 10 partial refunds, duplicate refund window awareness.

## 2. Developer Experience Features

### Fluent API

```php
Bkash::payment()->create($data);
Bkash::payment()->execute($paymentId);
Bkash::payment()->query($paymentId);
Bkash::refund()->create($data);
Bkash::agreement()->create($data);
```

### Multi-account / Multi-tenant

```php
Bkash::account('secondary')->payment()->create($data);
Bkash::withCredentials($tenantCredentials)->payment()->create($data);
```

### Typed DTOs
- `CreatePaymentData`, `PaymentResponse`
- `RefundData`, `RefundResponse`
- `AgreementData`, `AgreementResponse`
- Helpers: `isCompleted()`, `isInitiated()`, `isFailed()`, `toArray()`.

### Exception Hierarchy
- `BkashException`
  - `BkashAuthException`
  - `BkashPaymentException`
  - `BkashRefundException`
  - `BkashAgreementException`
  - `BkashWebhookException`
  - `BkashPayoutException`

Exceptions should carry: `errorCode`, `errorMessage`, `statusCode`, `rawResponse`, `context`.

### Events
- `PaymentCreated`, `PaymentExecuted`, `PaymentFailed`
- `RefundCreated`, `RefundFailed`
- `AgreementCreated`, `AgreementExecuted`, `AgreementCancelled`
- `WebhookReceived`, `WebhookVerified`

## 3. Security Features

- HTTPS/TLS 1.2+ expectation; no SSL verification disable.
- Secret/token redaction in logs.
- Callback verification via API query/execute, not blind trust.
- Webhook signature verification middleware.
- Input validation for amount, currency, intent, invoice/reference, callback URL.
- CSRF exclusion only for webhook endpoint; signature required.
- Audit logging for payment/refund/webhook lifecycle.

## 4. Operational Features

### Per-Feature Toggles — Implemented
- kash.features.* env (BKASH_PAYMENTS_ENABLED, BKASH_REFUNDS_ENABLED, BKASH_AGREEMENTS_ENABLED, BKASH_RECURRING_ENABLED, BKASH_DYNAMIC_CHARGING_ENABLED, BKASH_PAYMENT_LINKS_ENABLED, default on); disabling throws FEATURE_DISABLED; plus route flags (BKASH_ROUTES_ENABLED, BKASH_ADMIN_ENABLED, BKASH_WEBHOOKS_ENABLED, BKASH_PERSIST_PAYMENTS). Feature flag != bKash server-side product access.

### Optional Persistence — Implemented
- Publishable migrations/models for payments, refunds, agreements, webhooks (all four shipped).
- Store `payment_id`, `trx_id`, `agreement_id`, invoice, amount, status, raw response, timestamps.
- Useful for reconciliation, admin reporting, idempotency.

### Artisan Commands — Implemented
- `bkash:install` - publish config/routes/migrations.
- `bkash:health` - verify credentials and token grant.
- `bkash:sync-payments`, `bkash:reconcile`, `bkash:webhook-simulate`, `bkash:migrate-data`, `bkash:production-check`.
- (manual status checks available via services `Bkash::payment()->query()` / `Bkash::refund()->status()`; no `bkash:payment:query` command.)

### Logging & Observability — Implemented
- Dedicated log channel (`BKASH_LOGGING_CHANNEL`).
- Correlation IDs in logs and exceptions.
- Redacted request/response debug logging (`BKASH_LOGGING_ENABLED`).
- Optional persistence tables double as audit trail; publishable stubs for listeners/notifications.

## 5. Advanced bKash Product Coverage

| Feature | Priority | Notes |
|---|---:|---|
| Agreement | P1 | Create/execute/query/cancel |
| Payment with Agreement | P1 | PIN-only repeat payment |
| Auth & Capture | P2 | Hold/capture/void |
| Dynamic Charging | P2 | Product-specific, configurable |
| Webhook/IPN | P2 | Async status updates |
| B2C/B2B Payout | P3 | Disbursement product, separate credentials/permissions |
| Recurring Payment | P3 | Depends on agreement/product enablement |

## 6. Testing & Quality Features

- `Http::fake()` based API tests.
- `Bkash::fake()` helper for consuming apps.
- Contract tests for v2 payloads.
- Sandbox integration test suite (opt-in, env guarded).
- Larastan/PHPStan, Pint, CI matrix.
- Backward-compatibility tests for legacy field aliases if adapter enabled.

## 7. Optional Admin UI (Publishable)

UI হবে package-এর **optional module** হিসেবে, যাতে যারা শুধু API ব্যবহার করতে চায় তারা lightweight রাখতে পারে।

### Dashboard
- আজ/গত ৭ দিন/৩০ দিনের payment summary (total, completed, failed, initiated, refunded amount).
- Recent transactions table.
- Token/health status card (sandbox/production, last token refresh, callback/webhook health).

### Payments Page
- Payment list with filters: status, date range, invoice, trxId, paymentId, amount.
- Payment details view: bKash response fields, timeline (created, callback received, executed, queried, refunded).
- Manual actions: Query status, retry-safe execute check, copy payment/trx IDs.
- Export CSV.

### Refunds Page
- Refund list with filters: refund status, date range, original trxId, refund trxId.
- Create refund form: `paymentId`, `trxId`, `refundAmount`, `sku`, `reason`.
- Refund status check/history view.
- Guardrails shown in UI: max refundable amount, 60-day window, partial refund count.

### Agreements Page (Phase 2)
- Agreement list/status/cancel action.
- Agreement-linked payments view.

### Webhooks/IPN Page (Phase 3)
- Incoming webhook/event log.
- Signature valid/invalid status.
- Payload viewer (redacted secrets).
- Reprocess/retry safe action.

### Settings/Health Page
- Sandbox/production mode indicator.
- Credential health check (`bkash:health` result).
- Callback URL, webhook URL, package version, API version.
- Log/audit config visibility (no secret values shown).

### UI Tech Options

| Option | Use case | Notes |
|---|---|---|
| **Blade + Tailwind/Bootstrap** | Default publishable UI | সহজ, Laravel-native, কোনো frontend build বাধ্যতামূলক না |
| **Livewire** | Interactive dashboard | Filter/search/refund form সহজে reactive করা যায় |
| **Inertia/Vue/React** | Existing SPA admin stack | API endpoints/component stubs publish করা যেতে পারে |

**Recommendation:** MVP-তে Blade-based publishable UI, পরে Livewire/Inertia adapter। UI routes default ভাবে disabled থাকবে; `BKASH_UI_ENABLED=true` করলে enable হবে এবং auth/gate middleware বাধ্যতামূলক থাকবে।

## 8. Payment & Transaction Operations

- **Idempotency key support:** একই invoice/request বারবার submit হলে duplicate payment/refund/create action prevent করা।
- **Auto status sync:** pending/initiated payment periodic query করে final status আপডেট; `bkash:sync-payments` command।
- **Execute timeout recovery:** execute timeout হলে auto query fallback, status `Initiated` হলে controlled retry policy।
- **Payment link/invoice page:** shareable hosted payment link, expiry, paid/expired/cancelled status।
- **Partial capture/void:** Auth & Capture flow-এর জন্য hold, capture, void, expiry tracking।
- **Reconciliation report:** bKash transaction vs local DB mismatch report, CSV/Excel export।
- **Manual reconciliation tools:** paymentId/trxId দিয়ে lookup, status refresh, note/audit attach।

## 9. Refund & Customer Support

- **Refund eligibility checker:** `maxRefundableAmount`, 60-day window, previous refund count/history check করে refund allow/block।
- **Refund approval workflow:** support creates request, admin approves, system executes; approval audit log।
- **Refund guardrails:** duplicate refund window warning, amount validation, SKU/reason required validation।
- **Customer notifications:** payment success/fail/refund events থেকে SMS/email/notification dispatch hooks।
- **Support timeline:** payment/refund/agreement/webhook timeline একসাথে customer support view-তে দেখা।

## 10. Security, Compliance & Access Control

> Details/canonical rules: [security-and-dx](./security-and-dx)

- **Callback verification:** callback blindly trust নয়; Query/Execute/status + expected invoice/amount match।
- **Webhook verification:** signature/HMAC verification, replay protection, invalid reject।
- **RBAC/Permissions:** `bkash.view`, `bkash.refund.create`, `bkash.refund.approve`, `bkash.settings.manage` ইত্যাদি।
- **Audit trail:** payment/refund/config/webhook actions-এর immutable log।
- **Encrypted sensitive fields:** raw response/PII encrypt-at-rest option।
- **IP allowlist/rate limit:** webhook endpoint protection।
- **Secret hygiene:** env-only secrets, redacted logs/exceptions, SSL verify always on।

## 11. Developer Experience & Integrations

- **`Bkash::fake()` rich scenarios:** success, insufficient balance, timeout, duplicate execute, refund pending, invalid signature, webhook replay।
- **Webhook/callback simulator:** local sandbox payload replay করার artisan command।
- **Publishable stubs:** controller, notification, mail, view, policy, Livewire/Filament resource stubs।
- **OpenAPI/Postman collection:** package API/admin endpoint documentation।
- **Framework integrations:** Filament/Nova/Backpack admin resources/widgets, Laravel Notification/Mail templates।
- **SDK ergonomics:** typed DTOs, enums, fluent builders, clear exception codes, legacy v1.2.0-beta adapter option।

## 12. Observability & Operations

- **Health dashboard:** token status, last successful API call, callback/webhook latency, error rate।
- **Alerting:** repeated payment failure, token grant limit hit, webhook signature failure, refund failure হলে Slack/Email alert।
- **Rate-limit guard:** grant/refresh token call/hour package-level guardrail এবং cache lock।
- **Structured logging:** correlation IDs (`payment_id`, `trx_id`, `invoice`, `agreement_id`), redacted payloads, configurable channel।
- **Dead-letter/retry queue:** webhook event processing failure হলে retry queue/dead-letter handling।

## 13. Advanced bKash Product Features

- **Agreement management:** create/execute/query/cancel, customer wallet binding, agreement-linked payment history।
- **Recurring/subscription billing:** schedule-based charge, retry policy, dunning, subscription status।
- **Dynamic charging:** service fee/slab/percentage configuration, charge breakdown visibility।
- **Payout/Disbursement:** B2C/B2B payout, beneficiary management, payout status tracking, reconciliation।
- **Webhook/IPN event processor:** idempotent event store, signature verification, async processing, replay protection।
- **Multi-account routing rules:** amount, tenant, product type, environment অনুযায়ী account selection।

## 14. সীমাবদ্ধতা ও bKash-side Requirements

প্যাকেজ API integration + app-side safeguard দেয়। নিচের বিষয়গুলো **bKash-এর নিজের product/contract/API-এর অধীনে**, কোড দিয়ে বদলানো যায় না। Docs-এ এগুলো স্পষ্ট রাখা হয়েছে যাতে go-live-এর আগে expectation ঠিক থাকে।

| Area | প্যাকেজ যা করে | bKash যা নিয়ন্ত্রণ করে |
|---|---|---|
| Dynamic Charging settlement | fee হিসাব (`FeeBreakdown`), total-এ যোগ, `subMerchantName` + `merchantAssociationInfo` (TLV `MI`/`MW`/`RF`) পাঠায় | service fee আসলে **কে বহন/settle করবে** (customer না merchant) — এটা merchant agreement-এ নির্ধারিত |
| Recurring (no re-approval) | agreement save + `payment-with-agreement/create` + `executeChargeSafely()` | সত্যিকারের "no approval" debit-এর জন্য merchant account-এ **Recurring Payment** product enable থাকতে হবে |
| Agreements / Refunds / Dynamic Charging | feature flag + API + admin UI | product **server-side** enable না থাকলে flag দিলেও API fail করবে |
| Callback / return URL trust | callback-এর `status`/params blindly বিশ্বাস করে না; Execute/Query দিয়ে state + amount + invoice মিলিয়ে confirm করে | callback signature শুধু hint, proof নয়; server-to-server confirmation-ই source of truth |
| Payout / Disbursement | implement করা নেই (out of scope) | আলাদা product approval + dedicated payout API |
| Fee, settlement timing, limit | API যা ফেরত দেয় তা-ই দেখায় | fee rate, T+ schedule, settlement account, transaction limit — contract অনুযায়ী |
| Sandbox vs production | একই code path, আলাদা base URL/key | sandbox-এ কিছু product ভিন্ন/সীমিত; sandbox key production-এ কাজ করে না |

### ব্যবহারিক ফলাফল

- **Flag ≠ permission:** `BKASH_RECURRING_ENABLED=true` শুধু package path খোলে; bKash merchant-এ Recurring enable না থাকলে call bKash-এর পাশেই fail করবে।
- **Scheduling আপনার app-এ:** প্যাকেজ safe charge execute করে, scheduler চালায় না। Laravel `Schedule` + নিজের idempotency key ব্যবহার করুন।
- **Dynamic Charging-এর আলাদা endpoint নেই:** এটা `payment/create`-এর উপর চলে; fee engine শুধু calculation helper, bKash settlement instruction নয়।
- **দুই logging switch, দুই কাজ:** `BKASH_LOGGING_ENABLED` = log channel-এ debug; `BKASH_LOG_DATABASE` = `bkash_logs`-এ redacted audit row।
- **`raw`-এ PII থাকতে পারে:** redaction শুধু secret-এ, customer data-য় নয় — `bkash_payments.raw`, `bkash_webhooks.payload`, `bkash_logs`-এর retention/purge নীতি আপনার দায়িত্ব।
- **callback `signature` একা authentication নয়:** final state সবসময় Execute/Query দিয়ে resolve করুন (প্যাকেজ `executeSafely()` + callback/webhook handler-এ এটাই করে)।

### Go-live-এর আগে bKash relationship manager-এর সাথে confirm করুন

- [ ] Merchant account live (sandbox নয়) এবং `BKASH_CALLBACK_URL` HTTPS-এ reachable।
- [ ] যে product ব্যবহার করবেন সেগুলো enable: Payments, Refunds, Agreements, Recurring, Dynamic Charging।
- [ ] Refund rule (window, partial refund, `sku`/`reason` requirement) আপনার support flow-এর সাথে মেলে।
- [ ] Fee model এবং service fee কে বহন করবে — লিখিতভাবে agreed।
- [ ] Settlement account, T+ schedule, transaction limit জানা আছে।
- [ ] Production credential `.env`-এ, `BKASH_SANDBOX=false` এবং `APP_ENV=production`।
