![laravel-bkash banner](./art/banner.png)

# Laravel bKash

Secure, user-friendly Laravel package for **bKash Tokenized Checkout v2**.

> Status: Phase 1 MVP scaffold in progress.

## Features (MVP)

- Token grant/refresh with cache lock
- Payment create/execute/query/search
- Refund/refund status (`sku`, `reason` required)
- Typed DTOs and domain exceptions
- Laravel auto-discovery, config publishing, callback route

## Installation

```bash
composer require nafiur/laravel-bkash
```

Publish config:

```bash
php artisan vendor:publish --tag=bkash-config
```

## Configuration

Set `.env` values:

```env
BKASH_SANDBOX=true
BKASH_APP_KEY=
BKASH_APP_SECRET=
BKASH_USERNAME=
BKASH_PASSWORD=
BKASH_CALLBACK_URL=https://your-app.com/bkash/callback
```

## Usage

```php
use Nafiur\Bkash\Facades\Bkash;

$payment = Bkash::payment()->create([
    'amount' => 100,
    'invoice' => 'INV-1001',
    'payer_reference' => '017XXXXXXXX',
    'callback_url' => route('bkash.callback'),
]);

return redirect()->away($payment->bkashUrl());
```

Execute after callback:

```php
$payment = Bkash::payment()->execute($paymentId);
```

Refund:

```php
$refund = Bkash::refund()->refund([
    'payment_id' => $paymentId,
    'trx_id' => $trxId,
    'refund_amount' => 10,
    'sku' => 'SKU-123',
    'reason' => 'Customer request',
]);
```

## API Version Flexibility

Version, endpoint paths à¦à¦¬à¦‚ field-alias à¦¤à¦¿à¦¨à¦Ÿà¦¾à¦‡ dynamic:

- **Default:** `v2` (`config('bkash.api_version')`)
- **Per-account override:** account-à¦ `api_version` à¦¦à¦¿à¦²à§‡ à¦¸à§‡à¦Ÿà¦¾à¦‡ à¦¬à§à¦¯à¦¬à¦¹à¦¾à¦° à¦¹à¦¬à§‡
- **Runtime override:** `Bkash::version('v3')->payment()->create([...])`
- **Custom profile:** `VersionProfile` implement à¦•à¦°à§‡ config à¦¬à¦¾ `Bkash::extend()` à¦¦à¦¿à§Ÿà§‡ register
- **Endpoint override:** à¦•à§‹à¦¨à§‹ à¦à¦•à¦Ÿà¦¾ path à¦¬à¦¦à¦²à¦¾à¦²à§‡ à¦¨à¦¤à§à¦¨ profile à¦²à¦¾à¦—à¦¬à§‡ à¦¨à¦¾:

```php
// config/bkash.php
'endpoint_overrides' => ['payment.create' => 'payment/create2'],

// à¦…à¦¥à¦¬à¦¾ account-specific
'accounts' => [
    'default' => [
        // ...
        'api_version' => 'v1.2.0-beta', // legacy support
        'endpoint_overrides' => ['payment.query' => 'query/payment2'],
    ],
],
```

Built-in versions: `v2`, `v1.2.0-beta` (alias `v1`)à¥¤ Legacy profile-à¦Ÿà¦¿ request/response key-à¦“ translate à¦•à¦°à§‡ (`paymentID` â†” `paymentId`, `trxID` â†” `trxId`), à¦¤à¦¾à¦‡ DTO à¦¸à¦¬ version-à¦ à¦à¦•à¦‡à¦­à¦¾à¦¬à§‡ à¦•à¦¾à¦œ à¦•à¦°à§‡à¥¤

## Testing

```bash
composer test
```

## Docs

Planning docs are in `J:\laragon\www\package\laravel-bkash-docs`.
