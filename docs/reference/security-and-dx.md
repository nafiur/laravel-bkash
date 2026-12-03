---
title: Security & DX
weight: 5
---

## Security Principles

| Area | Default Policy | Implementation Note |
|---|---|---|
| **Secrets** | Secrets only in env/config, never hardcode | `BKASH_APP_KEY`, `BKASH_APP_SECRET`, `BKASH_USERNAME`, `BKASH_PASSWORD`, webhook secrets env-driven |
| **TLS** | HTTPS only, TLS 1.2+ | Use Laravel HTTP client; never disable SSL verification |
| **Token safety** | Token cache with lock + expiry buffer | `Cache::lock()` to avoid concurrent grant storm; refresh before expiry; respect bKash rate limit (max 2 grant/refresh per hour) |
| **Credential exposure** | Never log secrets/tokens | Redact `Authorization`, `password`, `app_secret`, `refresh_token` in logs |
| **Callback trust** | Do not trust callback query params alone | Validate `paymentID` status with Execute/Query API; verify expected merchant invoice/amount/state |
| **Webhook trust** | Verify signature before processing | HMAC verification middleware; reject invalid signature with 401/403; store raw event for audit |
| **Idempotency** | Safe retries and duplicate protection | Execute only once per payment; on timeout call Query before retry; refund duplicate-window handling; idempotency keys for internal operations |
| **Input validation** | Validate all outgoing/incoming payloads | DTO/Request validation, amount format, invoice/reference regex/length, currency/intent whitelist |
| **Least privilege** | Minimal permissions and exposure | Admin routes protected by auth/gate; webhook route excluded from CSRF only where necessary and signature-verified |
| **Auditability** | Persist important payment events | Store paymentID, trxID, status, amount, invoice, timestamps, raw response (redacted) |

## Known bKash Rules to Encode

- `id_token` expires in ~3600s; refresh at 50th-55th minute.
- Grant/Refresh token: max 2 calls/hour; exceeding limit may block app for 1 hour.
- `paymentID`: valid 24 hours, execute once, can be queried/searched after execute attempt.
- Execute timeout: if no response within 30s, call Query Payment. Retry Create only if status is `Initiated`.
- Refund: up to 10 partial refunds per transaction, within 60 days, within `maxRefundableAmount`; avoid duplicate refund within 10 minutes.
- Show bKash error message meaningfully to customer; do not expose raw sensitive internal errors.

## Developer Experience (DX)

### Simple, fluent API

```php
use Nafiur\Bkash\Facades\Bkash;

$payment = Bkash::payment()->create([
    'amount' => 100,
    'invoice' => 'INV-1001',
    'payer_reference' => '017XXXXXXXX',
    'callback_url' => route('bkash.callback'),
]);

return redirect()->away($payment->bkashUrl);
```

### Typed responses

```php
$result = Bkash::payment()->execute($paymentId);

if ($result->isCompleted()) {
    $trxId = $result->trxId;
}
```

### Clear exceptions

```php
try {
    Bkash::payment()->execute($paymentId);
} catch (BkashPaymentException $e) {
    // $e->errorCode(), $e->errorMessage(), $e->rawResponse()
}
```

### Events for app integration

- `PaymentCreated`
- `PaymentExecuted`
- `PaymentFailed`
- `PaymentQueried` (optional)
- `RefundCreated`
- `RefundFailed`
- `AgreementCreated`
- `AgreementExecuted`
- `WebhookReceived`

### Testing DX

- `Bkash::fake()` or `Http::fake()`-backed test helper.
- Fixture responses for success/failure/timeout/refund-pending.
- Sandbox health check command: `php artisan bkash:health`.
- Contract tests that validate request payload shape against official v2 docs.
- **Sandbox Test Wallet Credentials:**
  - Testing Numbers: `01929918378`, `01619777283`, `01619777282`, `01823074817`
  - OTP: `123456`
  - PIN: `12121`

## Logging & Observability

- Configurable log channel: `bkash`.
- Log request/response metadata, not secrets.
- Include correlation IDs: `payment_id`, `trx_id`, `merchant_invoice_number`, `agreement_id`.
- Separate levels: info for lifecycle, warning for recoverable fallback, error for terminal failures.
- Optional DB audit table for payment/refund/webhook events.

## Package Quality Gates

- PHPStan/Larastan level 8.
- Laravel Pint formatting.
- Pest/PHPUnit tests with HTTP fakes.
- CI matrix: PHP 8.2/8.3/8.4 + Laravel 10/11/12.
- Semantic versioning and changelog.
- Secure defaults in config; dangerous options explicitly opt-in.
