<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\Events\AgreementCreated;
use Nafiur\Bkash\Events\AgreementExecuted;

it('creates an agreement on v2', function () {
    Event::fake([AgreementCreated::class]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*agreement/create' => Http::response([
            'statusCode' => '0000',
            'statusMessage' => 'Successful',
            'paymentId' => 'TRAG1',
            'bkashURL' => 'https://sandbox.payment.bkash.com/agree',
            'agreementStatus' => 'Initiated',
        ]),
    ]);

    $agreement = (new BkashManager(config('bkash')))->agreement()->create('01700000000');

    expect($agreement->isInitiated())->toBeTrue()
        ->and($agreement->paymentId())->toBe('TRAG1')
        ->and($agreement->bkashUrl())->toBe('https://sandbox.payment.bkash.com/agree');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/agreement/create')
        && ($request->data()['payerReference'] ?? null) === '01700000000');

    Event::assertDispatched(AgreementCreated::class, fn ($event) => $event->agreement->paymentId() === 'TRAG1');
});

it('executes an agreement and returns the agreementId', function () {
    Event::fake([AgreementExecuted::class]);

    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*agreement/execute' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TRAG1',
            'agreementId' => 'AGM123',
            'payerReference' => '01700000000',
            'customerMsisdn' => '01700000000',
            'agreementStatus' => 'Completed',
        ]),
    ]);

    $agreement = (new BkashManager(config('bkash')))->agreement()->execute('TRAG1');

    expect($agreement->isCompleted())->toBeTrue()
        ->and($agreement->agreementId())->toBe('AGM123');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/agreement/execute')
        && ($request->data()['agreementId'] ?? null) === 'TRAG1');

    Event::assertDispatched(AgreementExecuted::class, fn ($event) => $event->agreement->agreementId() === 'AGM123');
});

it('queries and cancels an agreement by agreementId', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*agreement/status' => Http::response([
            'statusCode' => '0000',
            'agreementId' => 'AGM123',
            'agreementStatus' => 'Completed',
        ]),
        '*agreement/cancel' => Http::response([
            'statusCode' => '0000',
            'agreementId' => 'AGM123',
            'agreementStatus' => 'Cancelled',
        ]),
    ]);

    $agreement = new BkashManager(config('bkash'))->agreement();

    expect($agreement->status('AGM123')->isCompleted())->toBeTrue()
        ->and($agreement->cancel('AGM123')->agreementStatus())->toBe('Cancelled');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/agreement/status')
        && ($request->data()['agreementId'] ?? null) === 'AGM123');
});

it('charges against a saved agreement', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment-with-agreement/create' => Http::response([
            'statusCode' => '0000',
            'paymentId' => 'TRCH1',
            'bkashURL' => 'https://sandbox.payment.bkash.com/pay',
            'agreementId' => 'AGM123',
            'transactionStatus' => 'Initiated',
        ]),
    ]);

    $payment = (new BkashManager(config('bkash')))->agreement()->charge([
        'agreement_id' => 'AGM123',
        'amount' => 250,
        'invoice' => 'INV-9',
    ]);

    expect($payment->paymentId())->toBe('TRCH1')
        ->and($payment->isInitiated())->toBeTrue();

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/payment-with-agreement/create')
        && ($request->data()['agreementId'] ?? null) === 'AGM123'
        && ($request->data()['amount'] ?? null) === '250'
        && ($request->data()['merchantInvoiceNumber'] ?? null) === 'INV-9');
});

it('recovers an already-completed charge through the query fallback', function () {
    Http::fake([
        '*grant-token' => Http::response(tokenResponse()),
        '*payment-with-agreement/execute' => Http::response(alreadyCompletedError(), 400),
        '*query/payment' => Http::response(completedPayment()),
    ]);

    $payment = (new BkashManager(config('bkash')))->agreement()->executeChargeSafely('TRCH1');

    expect($payment->isCompleted())->toBeTrue()
        ->and($payment->trxId())->toBe('TRX9');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/query/payment'));
});

it('creates a legacy agreement on the shared create endpoint with mode', function () {
    config(['bkash.api_version' => 'v1.2.0-beta']);

    Http::fake([
        '*tokenized/checkout/token/grant' => Http::response(tokenResponse()),
        '*tokenized/checkout/create' => Http::response([
            'statusCode' => '0000',
            'paymentID' => 'TRAG1',
            'bkashURL' => 'https://sandbox.payment.bkash.com/agree',
            'agreementStatus' => 'Initiated',
        ]),
    ]);

    $agreement = (new BkashManager(config('bkash')))->agreement()->create('01700000000');

    // Legacy wire keys are normalized, so the DTO reads v2 style.
    expect($agreement->isInitiated())->toBeTrue()
        ->and($agreement->paymentId())->toBe('TRAG1');

    Http::assertSent(fn ($request) => Str::contains($request->url(), '/v1.2.0-beta/tokenized/checkout/create')
        && ($request->data()['mode'] ?? null) === '0000');
});
