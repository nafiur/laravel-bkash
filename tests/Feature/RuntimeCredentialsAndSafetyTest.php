<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\Exceptions\BkashRefundException;

it('resolves credentials at runtime via withCredentials', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'bkashURL' => 'https://sandbox.bkash.com/redirect',
        ]),
    ]);

    $manager = new BkashManager(config('bkash'));

    $payment = $manager->withCredentials([
        'app_key' => 'tenant-app-key',
        'app_secret' => 'tenant-app-secret',
        'username' => 'tenant-user',
        'password' => 'tenant-pass',
    ])->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);

    expect($payment->paymentId())->toBe('TR001');

    // The tenant's credentials were actually used on the wire.
    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/payment/create')
            && $request->hasHeader('X-App-Key', 'tenant-app-key');
    });

    // The token request also used the runtime credentials.
    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/grant-token')) {
            return false;
        }

        return ($request->data()['app_key'] ?? null) === 'tenant-app-key';
    });
});

it('requires all four runtime credentials', function () {
    $manager = new BkashManager(config('bkash'));

    expect(fn () => $manager->withCredentials(['app_key' => 'x'])->payment()->create([]))
        ->toThrow(InvalidArgumentException::class, 'app_secret');
});

it('keeps configured accounts working after a runtime-credentials clone', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001']),
    ]);

    $manager = new BkashManager(config('bkash'));

    // Cloning with runtime credentials must not mutate the original manager.
    $manager->withCredentials([
        'app_key' => 't', 'app_secret' => 't', 'username' => 't', 'password' => 't',
    ]);

    $payment = $manager->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);
    expect($payment->paymentId())->toBe('TR001');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/payment/create')
        && $request->hasHeader('X-App-Key', config('bkash.accounts.default.app_key')));
});

it('refunds only when the payment passes the eligibility gate', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*query/payment' => Http::response(completedPayment()),
        '*refund/payment/status' => Http::response([
            'statusCode' => '0000',
            'refundTransactions' => [],
        ]),
        '*refund/payment/transaction' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'trxId' => 'TRX9',
            'refundTrxId' => 'RFX1',
            'refundAmount' => '50',
        ]),
    ]);

    $manager = new BkashManager(config('bkash'));

    [$refund, $report] = $manager->refund()->refundIfEligible([
        'payment_id' => 'TR001',
        'trx_id' => 'TRX9',
        'refund_amount' => 50,
        'sku' => 'SKU-1',
        'reason' => 'damaged item',
    ]);

    expect($refund->refundTrxId())->toBe('RFX1')
        ->and($report['eligible'])->toBeTrue();
});

it('blocks the refund before it reaches bKash when not eligible', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*query/payment' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'transactionStatus' => 'Initiated',
            'amount' => '100',
        ]),
        '*refund/payment/status' => Http::response([
            'statusCode' => '0000',
            'refundTransactions' => [],
        ]),
    ]);

    $manager = new BkashManager(config('bkash'));

    expect(fn () => $manager->refund()->refundIfEligible([
        'payment_id' => 'TR001',
        'trx_id' => 'TRX9',
        'refund_amount' => 50,
        'sku' => 'SKU-1',
        'reason' => 'damaged item',
    ]))->toThrow(BkashRefundException::class, 'Refund not eligible');

    // No refund request ever left the app.
    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/refund/payment/transaction'));
});

it('writes redacted request logs when logging is enabled', function () {
    config(['bkash.logging.enabled' => true]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001']),
    ]);

    Log::shouldReceive('channel')->once()->andReturnSelf();
    Log::shouldReceive('debug')->once()->withArgs(
        function (string $message, array $context) {
            if ($message !== 'bkash api request' || ($context['endpoint'] ?? '') !== 'payment.create') {
                return false;
            }

            // No secret ever reaches the log, and every line carries a correlation id.
            return str_contains(json_encode($context['payload'] ?? []), 'password') === false
                && ! empty($context['correlation_id']);
        }
    );

    (new BkashManager(config('bkash')))->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);
});

it('does not log when logging is disabled', function () {
    config(['bkash.logging.enabled' => false]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TR001']),
    ]);

    Log::shouldReceive('debug')->never();

    (new BkashManager(config('bkash')))->payment()->create(['amount' => 100, 'invoice' => 'INV-1']);
});
