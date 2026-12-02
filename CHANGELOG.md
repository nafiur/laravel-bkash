# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
