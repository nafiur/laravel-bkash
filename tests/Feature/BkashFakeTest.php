<?php

use Nafiur\Bkash\Exceptions\BkashPaymentException;
use Nafiur\Bkash\Exceptions\BkashRefundException;
use Nafiur\Bkash\Facades\Bkash;

it('fakes the payment flow with real services and canned responses', function () {
    $fake = Bkash::fake();

    $payment = Bkash::payment()->create(['amount' => 100, 'invoice' => 'INV-1']);

    expect($payment->paymentId())->toBe('TRFAKE0001')
        ->and($payment->isInitiated())->toBeTrue();

    $executed = Bkash::payment()->executeSafely('TRFAKE0001');

    expect($executed->isCompleted())->toBeTrue()
        ->and($executed->trxId())->toBe('TRXFAKE0001');

    $fake->assertCalled('payment.create');
    $fake->assertExecuted('TRFAKE0001');
});

it('keeps the local refund duplicate guard active in fake mode', function () {
    $fake = Bkash::fake();

    $payload = [
        'payment_id' => 'TRFAKE0001',
        'trx_id' => 'TRXFAKE0001',
        'refund_amount' => 50,
        'sku' => 'SKU-1',
        'reason' => 'damaged item',
    ];

    expect(Bkash::refund()->refund($payload)->refundTrxId())->toBe('RFXFAKE0001');
    $fake->assertCalled('refund.create');

    expect(fn () => Bkash::refund()->refund($payload))
        ->toThrow(BkashRefundException::class, 'Duplicate refund blocked');

    $fake->assertCalled('refund.create', 1);
});

it('simulates failures with failWith', function () {
    $fake = Bkash::fake();
    $fake->failWith('payment.execute', '2003', 'Insufficient Balance', BkashPaymentException::class);

    expect(fn () => Bkash::payment()->execute('TRFAKE0001'))
        ->toThrow(BkashPaymentException::class, 'Insufficient Balance');
});

it('exercises the safe recovery path entirely in fake mode', function () {
    $fake = Bkash::fake();
    $fake->failWith('payment.execute', '2062', 'The payment has already been completed', BkashPaymentException::class);

    // execute fails with "already completed", so executeSafely falls back
    // to query — which returns the fake's Completed response.
    $payment = Bkash::payment()->executeSafely('TRFAKE0001');

    expect($payment->isCompleted())->toBeTrue();

    $fake->assertCalled('payment.query');
});

it('supports custom success responses', function () {
    $fake = Bkash::fake();
    $fake->withResponse('payment.query', [
        'statusCode' => '0000',
        'paymentId' => 'TRFAKE0001',
        'transactionStatus' => 'Authorized',
    ]);

    $payment = Bkash::payment()->query('TRFAKE0001');

    expect($payment->transactionStatus())->toBe('Authorized');
});

it('fakes the agreement flow', function () {
    $fake = Bkash::fake();

    $agreement = Bkash::agreement()->create('01700000000');

    expect($agreement->isInitiated())->toBeTrue();

    $executed = Bkash::agreement()->execute('TRFAKEAGR1');

    expect($executed->isCompleted())->toBeTrue()
        ->and($executed->agreementId())->toBe('AGMFAKE0001');

    $fake->assertCalled('agreement.create');
    $fake->assertCalled('agreement.execute');
});

it('records nothing when nothing is called', function () {
    $fake = Bkash::fake();

    $fake->assertNothingSent();
});
