<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Nafiur\Bkash\BkashManager;

it('captures an authorized payment', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/capture' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'trxId' => 'TRX9',
            'transactionStatus' => 'Completed',
            'amount' => '100',
        ]),
    ]);

    $payment = (new BkashManager(config('bkash')))->payment()->capture('TR001');

    expect($payment->isCompleted())->toBeTrue()
        ->and($payment->trxId())->toBe('TRX9');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/payment/capture')
        && ($request->data()['paymentId'] ?? null) === 'TR001');
});

it('voids an authorized payment', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment/void' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'transactionStatus' => 'Void',
        ]),
    ]);

    $payment = (new BkashManager(config('bkash')))->payment()->void('TR001');

    expect($payment->transactionStatus())->toBe('Void');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/payment/void')
        && ($request->data()['paymentId'] ?? null) === 'TR001');
});
