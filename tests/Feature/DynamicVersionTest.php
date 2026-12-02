<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Nafiur\Bkash\BkashManager;

function tokenResponse(): array
{
    return [
        'statusCode' => '0000',
        'statusMessage' => 'Successful',
        'id_token' => 'test-id-token',
        'refresh_token' => 'test-refresh-token',
        'expires_in' => 3600,
    ];
}

it('targets v2 endpoints by default', function () {
    Http::fake([
        '*tokenized.sandbox.bka.sh/v2/tokenized-checkout/auth/grant-token' => Http::response(tokenResponse()),
        '*tokenized.sandbox.bka.sh/v2/tokenized-checkout/payment/create' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TR001',
            'bkashURL' => 'https://sandbox.payment.bkash.com/pay',
            'transactionStatus' => 'Initiated',
        ]),
    ]);

    $bkash = new BkashManager(config('bkash'));

    $payment = $bkash->payment()->create([
        'amount' => 100,
        'invoice' => 'INV-1',
        'payer_reference' => '01700000000',
    ]);

    expect($payment->paymentId())->toBe('TR001')
        ->and($payment->isInitiated())->toBeTrue();

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/v2/tokenized-checkout/payment/create'));
});

it('runs against a legacy account using v1.2.0-beta', function () {
    config(['bkash.api_version' => 'v1.2.0-beta']);

    Http::fake([
        '*v1.2.0-beta/tokenized/checkout/token/grant' => Http::response(tokenResponse()),
        '*v1.2.0-beta/tokenized/checkout/execute' => Http::response([
            'statusCode' => '0000',
            'statusMessage' => 'Successful',
            'paymentID' => 'TR001',
            'trxID' => 'TRX9',
            'transactionStatus' => 'Completed',
            'amount' => '100',
        ]),
    ]);

    $bkash = new BkashManager(config('bkash'));

    $payment = $bkash->payment()->execute('TR001');

    // Legacy wire keys are normalized, so DTOs work across versions.
    expect($payment->paymentId())->toBe('TR001')
        ->and($payment->trxId())->toBe('TRX9')
        ->and($payment->isCompleted())->toBeTrue();

    Http::assertSent(function ($request) {
        return Str::contains($request->url(), '/v1.2.0-beta/tokenized/checkout/execute')
            && ($request->data()['paymentID'] ?? null) === 'TR001';
    });
});
