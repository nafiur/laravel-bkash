<?php

use Illuminate\Support\Facades\Http;
use Nafiur\Bkash\BkashManager;

it('charges a saved agreement once', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment-with-agreement/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TRAG', 'transactionStatus' => 'Initiated']),
    ]);

    $m = new BkashManager(config('bkash'));

    $payment = $m->recurring()->charge([
        'agreement_id' => 'AGM1', 'amount' => 500, 'invoice' => 'SUB-1',
    ]);

    expect($payment->paymentId())->toBe('TRAG');
});

it('charges a scheduled recurring payment with safe execution', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment-with-agreement/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TRAG', 'transactionStatus' => 'Initiated']),
        '*payment-with-agreement/execute' => Http::response(['statusCode' => '0000', 'paymentId' => 'TRAG', 'trxId' => 'TRX9', 'transactionStatus' => 'Completed', 'amount' => '500']),
    ]);

    $m = new BkashManager(config('bkash'));

    $payment = $m->recurring()->chargeScheduled([
        'agreement_id' => 'AGM1', 'amount' => 500, 'invoice' => 'SUB-2026-12',
    ]);

    expect($payment->isCompleted())->toBeTrue()->and($payment->trxId())->toBe('TRX9');

    // default intent/currency applied
    Http::assertSent(fn ($request) => str_contains($request->url(), '/payment-with-agreement/create')
        && ($request->data()['intent'] ?? null) === 'sale');
});

it('recovers a scheduled charge when execute reports already completed', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment-with-agreement/create' => Http::response(['statusCode' => '0000', 'paymentId' => 'TRAG', 'transactionStatus' => 'Initiated']),
        '*payment-with-agreement/execute' => Http::response(['externalCode' => '2062', 'errorMessageEn' => 'The payment has already been completed'], 400),
        '*query/payment' => Http::response(['statusCode' => '0000', 'paymentId' => 'TRAG', 'trxId' => 'TRX9', 'transactionStatus' => 'Completed', 'amount' => '500']),
    ]);

    $m = new BkashManager(config('bkash'));

    $payment = $m->recurring()->chargeScheduled(['agreement_id' => 'AGM1', 'amount' => 500, 'invoice' => 'SUB-1']);

    expect($payment->isCompleted())->toBeTrue();
});
