<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\Events\PaymentCreated;
use Nafiur\Bkash\Events\PaymentExecuted;
use Nafiur\Bkash\Exceptions\BkashPaymentException;
use Nafiur\Bkash\Exceptions\BkashRefundException;

it('dispatches PaymentCreated when a payment is created', function () {
    Event::fake([PaymentCreated::class]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/create' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'bkashURL' => 'https://sandbox.payment.bkash.com/pay',
            'transactionStatus' => 'Initiated',
        ]),
    ]);

    $payment = (new BkashManager(config('bkash')))->payment()->create([
        'amount' => 100,
        'invoice' => 'INV-1',
    ]);

    expect($payment->paymentId())->toBe('TR001');

    Event::assertDispatched(PaymentCreated::class, fn ($event) => $event->payment->paymentId() === 'TR001');
});

it('recovers an already-completed payment through the query fallback', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response(alreadyCompletedError(), 400),
        '*query/payment' => Http::response(completedPayment()),
    ]);

    $payment = (new BkashManager(config('bkash')))->payment()->executeSafely('TR001');

    expect($payment->isCompleted())->toBeTrue()
        ->and($payment->trxId())->toBe('TRX9');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/query/payment'));
});

it('falls back to query when execute times out', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => fn () => throw new ConnectionException('cURL error 28: connection timed out'),
        '*query/payment' => Http::response(completedPayment()),
    ]);

    $payment = (new BkashManager(config('bkash')))->payment()->executeSafely('TR001');

    expect($payment->isCompleted())->toBeTrue()
        ->and($payment->trxId())->toBe('TRX9');
});

it('rethrows non-recoverable execute errors without querying', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response([
            'internalCode' => 'insufficient_balance',
            'externalCode' => '2003',
            'errorMessageEn' => 'Insufficient Balance',
            'errorMessageBn' => null,
        ], 400),
    ]);

    $payment = (new BkashManager(config('bkash')))->payment();

    expect(fn () => $payment->executeSafely('TR001'))
        ->toThrow(BkashPaymentException::class, 'Insufficient Balance');

    Http::assertNotSent(fn ($request) => Str::contains($request->url(), '/query/payment'));
});

it('requires sku and reason on refunds per the v2 contract', function () {
    $refund = (new BkashManager(config('bkash')))->refund();

    $base = ['payment_id' => 'TR001', 'trx_id' => 'TRX9', 'refund_amount' => '50'];

    expect(fn () => $refund->refund($base + ['sku' => 'SKU-1']))
        ->toThrow(BkashRefundException::class, 'reason')
        ->and(fn () => $refund->refund($base + ['reason' => 'damaged item']))
        ->toThrow(BkashRefundException::class, 'sku');

    Http::assertNothingSent();
});

it('blocks duplicate refunds within the window bKash rejects', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*refund/payment/transaction' => Http::sequence([
            Http::response([
                'statusCode' => '0000',
                'paymentId' => 'TR001',
                'trxId' => 'TRX9',
                'refundTrxId' => 'RFX1',
                'refundAmount' => '50',
                'transactionStatus' => 'Completed',
            ]),
            Http::response([
                'statusCode' => '0000',
                'paymentId' => 'TR001',
                'trxId' => 'TRX9',
                'refundTrxId' => 'RFX2',
                'refundAmount' => '30',
                'transactionStatus' => 'Completed',
            ]),
        ]),
    ]);

    $refund = (new BkashManager(config('bkash')))->refund();

    $payload = [
        'payment_id' => 'TR001',
        'trx_id' => 'TRX9',
        'refund_amount' => '50',
        'sku' => 'SKU-1',
        'reason' => 'damaged item',
    ];

    expect($refund->refund($payload)->refundTrxId())->toBe('RFX1');

    // The identical refund is blocked locally, before hitting the bKash API.
    expect(fn () => $refund->refund($payload))
        ->toThrow(BkashRefundException::class, 'Duplicate refund blocked');

    // A different amount is a distinct refund and still goes through.
    expect($refund->refund([...$payload, 'refund_amount' => '30'])->refundTrxId())->toBe('RFX2');

    // Exactly two refund requests reached bKash.
    Http::assertSequencesAreEmpty();
});

it('verifies the callback through safe execution', function () {
    Event::fake([PaymentExecuted::class]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/execute' => Http::response(alreadyCompletedError(), 400),
        '*query/payment' => Http::response(completedPayment()),
    ]);

    // A double redirect (e.g. user refreshing the callback) still resolves
    // the real payment state instead of failing with 2062.
    $this->get('/bkash/callback?paymentId=TR001&status=success')->assertRedirect('/');

    Event::assertDispatched(PaymentExecuted::class, fn ($event) => $event->payment->trxId() === 'TRX9');
});

it('does not execute when the callback reports a non-success status', function () {
    Event::fake([PaymentExecuted::class]);
    Http::fake();

    $this->get('/bkash/callback?paymentId=TR001&status=cancel')->assertRedirect('/');

    Http::assertNothingSent();
    Event::assertNotDispatched(PaymentExecuted::class);
});
