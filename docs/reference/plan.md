---
title: Plan
weight: 6
---

> High-level plan. Detailed features: [features](./features). API coverage/roadmap: [api-roadmap](./api-roadmap).

## Goal

`laravel-bkash` নামে একটি modern Laravel package তৈরি করা, যা bKash Tokenized Checkout v2 API-এর উপর ভিত্তি করে secure, user-friendly, testable এবং production-ready payment integration দেবে।

## Design Principles

1. **Security by default** - SSL verify, secret redaction, callback/webhook verification, idempotency. See [security-and-dx](./security-and-dx).
2. **Laravel-first DX** - Facade, config, events, typed DTOs, domain exceptions, test fakes.
3. **API correctness** - official bKash v2 contract primary; legacy adapter optional.
4. **Extensible architecture** - Payment, Refund, Agreement, Auth-Capture, Webhook, Payout modules. See [architecture](./architecture).
5. **Safe operations** - token cache lock, timeout recovery, audit logs, rate-limit guard.

## Scope

### MVP
- Token grant/refresh, create/execute/query/search payment.
- Refund/refund status (`sku`, `reason` required).
- Callback handling, events, DTOs, exceptions.
- Idempotency basics, Pest tests with `Http::fake()`.

### Post-MVP
- Agreement, payment with agreement, Auth & Capture, dynamic charging.
- Webhooks/IPN, payout/disbursement.
- Reconciliation, alerts, approval workflow, payment links.
- Optional admin UI, RBAC, integrations.

## Phases (Summary)

| Phase | Focus | Key outputs | Status |
|---|---|---|---|
| **1. Foundation** | MVP checkout/refund | TokenManager, Payment/Refund services, `executeSafely()`, DTOs, exceptions, events, tests | Done |
| **2. Advanced Payment** | Agreement/Auth-Capture | Agreement flows + payment with agreement (`AgreementService` done); Auth-Capture & `withCredentials()` pending | In Progress |
| **3. Webhooks & Ops** | Async/reliability | Webhook verify/replay protection (fixtures added), sync command, persistence, payout | In Progress |
| **4. DX & Release** | Quality | `bkash:install`/`bkash:health` & `CHANGELOG.md` done; `Bkash::fake()`, Pint/Larastan/CI, Packagist release pending | In Progress |
| **5. Optional UI** | Admin dashboard | Payments/refunds/agreements/webhooks/settings pages, RBAC, audit | Planned |
| **6. Advanced Ops** | Business operations | Reconciliation, alerts, payment links, approvals, integrations, recurring | Planned |

Detailed phase checklist: [api-roadmap](./api-roadmap#release-roadmap).

## Key Technical Decisions

| Decision | Choice | Reason |
|---|---|---|
| Primary API | bKash v2 Tokenized Checkout | Current official docs |
| HTTP | Laravel HTTP client | Native, testable, fake/retry support |
| Token storage | Cache + lock + expiry buffer | Prevent stampede, respect rate limits |
| Response model | Typed DTOs/enums | Better DX and safety |
| Errors | Domain exceptions | Clear app-level handling |
| Persistence | Optional publishable migrations | Lightweight by default, production-ready when needed |
| Callback trust | Query/Execute verification | Callback params alone insufficient |

## Risks & Mitigation

| Risk | Mitigation |
|---|---|
| API version drift | Pin to v2 docs, contract tests, isolated legacy adapter |
| Token rate limit/block | Cache, lock, proactive refresh, no per-request grant |
| Duplicate/timeout payment | Query-before-retry, idempotency, persisted state |
| Sensitive data leakage | Redaction, encrypt-at-rest option, no SSL disable |
| Scope creep | MVP first, optional modules for UI/payout/recurring |