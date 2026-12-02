# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Dynamic version profile system: `v2` (default), `v1.2.0-beta` legacy profile,
  custom profiles via `versions` config / `Bkash::extend()`, and `endpoint_overrides`
  (global or per-account) so future bKash versions work without package changes.
- `TokenManager`: grant/refresh with cache lock, expiry buffer, grant/refresh
  rate-limit guard (max 2/hour per bKash rules), and automatic retry once on 401.
- `PaymentService`: `create`, `execute`, `executeSafely` (recovers from execute
  timeout / already-completed errors by falling back to Query), `query`, `search`.
- `RefundService`: `refund` (`sku` + `reason` required, with a 10-minute duplicate
  request guard) and `status` (full partial-refund history).
- Typed DTOs (`PaymentResponse`, `RefundResponse`) and domain exceptions carrying
  bKash error code, message, raw response, and context.
- Console commands: `bkash:install` (publish config + setup checklist) and
  `bkash:health` (credential validation, optional live token check with `--live`).
- Agreement flow: `AgreementService` (create/execute/status/cancel agreements,
  charge saved agreements with `charge()`/`executeChargeSafely()`), with legacy
  `mode` discriminator (`0000`/`0001`/`0011`) and `agreementID` key translation
  handled automatically by the v1.2.0-beta profile.
- Events: `PaymentCreated`, `PaymentExecuted`, `AgreementCreated`, `AgreementExecuted`.
- Pest test suite (unit + feature with `Http::fake()`).
- `.gitattributes` for consistent line endings and clean dist exports.

## [0.1.0] - TBD

First tagged release.
