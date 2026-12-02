<?php

use Nafiur\Bkash\BkashManager;
use Nafiur\Bkash\DTOs\PaymentResponse;
use Nafiur\Bkash\DTOs\RefundResponse;

function refundServiceForEligibility()
{
    return (new BkashManager(config('bkash')))->refund();
}

it('marks a completed payment as refundable', function () {
    $service = refundServiceForEligibility();

    $result = $service->eligibility(PaymentResponse::fromArray(completedPayment()), 50);

    expect($result['eligible'])->toBeTrue()
        ->and($result['reasons'])->toBe([]);
});

it('rejects refunds above the refundable amount', function () {
    $service = refundServiceForEligibility();

    $result = $service->eligibility(PaymentResponse::fromArray(completedPayment()), 150);

    expect($result['eligible'])->toBeFalse()
        ->and($result['reasons'])->toContain('The amount (150) exceeds the maximum refundable amount (100).');
});

it('rejects non-completed payments', function () {
    $service = refundServiceForEligibility();

    $result = $service->eligibility(PaymentResponse::fromArray([
        'statusCode' => '0000',
        'paymentId' => 'TR001',
        'transactionStatus' => 'Initiated',
        'amount' => '100',
    ]), 50);

    expect($result['eligible'])->toBeFalse()
        ->and($result['reasons'])->toContain('The payment is not in Completed state.');
});

it('rejects payments executed more than 60 days ago', function () {
    $service = refundServiceForEligibility();

    $result = $service->eligibility(PaymentResponse::fromArray([
        'statusCode' => '0000',
        'paymentId' => 'TR001',
        'transactionStatus' => 'Completed',
        'amount' => '100',
        'paymentExecuteTime' => '2026-01-01T10:00:00 GMT+0600',
    ]), 50);

    expect($result['eligible'])->toBeFalse()
        ->and($result['reasons'])->toContain('The payment was executed more than 60 days ago.');
});

it('rejects when the 10 partial refund limit is reached', function () {
    $service = refundServiceForEligibility();

    $status = RefundResponse::fromArray([
        'statusCode' => '0000',
        'refundTransactions' => array_fill(0, 10, [
            'refundTrxId' => 'RFX1',
            'refundAmount' => '10',
            'refundTransactionStatus' => 'Completed',
        ]),
    ]);

    $result = $service->eligibility(PaymentResponse::fromArray(completedPayment()), 10, $status);

    expect($result['eligible'])->toBeFalse()
        ->and($result['reasons'])->toContain('The payment already has the maximum of 10 partial refunds.');
});
