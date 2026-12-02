# Security Policy

## Supported Versions

| Version | Supported |
|---|---|
| 0.2.x | ✅ |
| < 0.2 | ❌ |

## Reporting a Vulnerability

Found a security issue? Please email **nrsajib@gmail.com** instead of opening a public issue. Include reproduction steps and, if possible, a suggested fix. You will get a response within 72 hours, and we will credit you in the release that fixes the report (unless you prefer to stay anonymous).

Please do **not** test against live bKash accounts or attempt denial-of-service.

## Security Measures

This package is designed to be safe by default:

- **SSL verification** is always on for bKash API calls.
- **Callback verification** — the built-in callback route never trusts callback parameters; it confirms every payment through Execute/Query before finalizing.
- **Execute safety** — on execute timeout, the package falls back to Query instead of retrying blindly, matching official guidance.
- **Webhook verification** — every incoming webhook is verified against the SNS signing certificate (only trusted `*.amazonaws.com` HTTPS cert URLs), replays are blocked by MessageId, and rejected messages dispatch a `WebhookFailed` event for alerting.
- **Rate-limit guard** — at most 2 token grant/refresh calls per hour (bKash's own limit) is enforced locally.
- **Duplicate-refund guard** — identical refund requests are blocked locally within bKash's 10-minute window.
- **Secret redaction** — opt-in request logging never writes `app_secret`, `password` or tokens, and `bkash:install` / `bkash:health` mask credentials in console output.
- **RBAC stays in your app** — the optional admin panel is disabled by default and its route middleware is fully configurable.
